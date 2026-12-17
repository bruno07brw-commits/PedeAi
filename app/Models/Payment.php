<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'method',
        'status',
        'amount',
        'needs_change',
        'change_for',
        'gateway',
        'gateway_reference',
        'pix_code',
        'card_brand',
        'card_last4',
        'failure_reason',
        'idempotency_key',
        'paid_at',
        'refunded_at',
        'refunded_amount',
    ];

    protected $hidden = ['idempotency_key'];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'change_for' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'needs_change' => 'boolean',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isPrepaid(): bool
    {
        return $this->method->isPrepaid();
    }

    /** Quanto o entregador precisa levar de troco. */
    public function changeToBring(): float
    {
        if (! $this->needs_change || $this->change_for === null) {
            return 0.0;
        }

        return max(0.0, round((float) $this->change_for - (float) $this->amount, 2));
    }

    /**
     * Muda o status só se ele ainda for o que esta instância conhece.
     *
     * @throws DomainException
     */
    public function transitionTo(PaymentStatus $to, array $attributes = []): void
    {
        $from = $this->status;

        if (! $from->canTransitionTo($to)) {
            throw new DomainException(
                'Não é possível mudar o pagamento de "'.$from->label().'" para "'.$to->label().'".'
            );
        }

        $changed = static::query()
            ->whereKey($this->getKey())
            ->where('status', $from->value)
            ->update(array_merge($attributes, ['status' => $to->value]));

        if ($changed === 0) {
            throw new DomainException('Este pagamento acabou de ser alterado. Atualize a página.');
        }

        $this->refresh();
    }

    public function approve(array $attributes = []): void
    {
        $this->transitionTo(PaymentStatus::Approved, array_merge($attributes, ['paid_at' => now()]));
    }

    public function decline(string $reason, array $attributes = []): void
    {
        $this->transitionTo(PaymentStatus::Declined, array_merge($attributes, ['failure_reason' => $reason]));
    }

    public function cancel(): void
    {
        $this->transitionTo(PaymentStatus::Cancelled);
    }

    public function refund(): void
    {
        $this->transitionTo(PaymentStatus::Refunded, [
            'refunded_at' => now(),
            'refunded_amount' => $this->amount,
        ]);
    }
}
