<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_name',
        'customer_phone',
        'customer_address',
        'notes',
        'payment_method',
        'status',
        'subtotal',
        'delivery_fee',
        'total',
        'coupon_id',
        'coupon_code',
        'discount_amount',
    ];

    // O token nunca sai em JSON por acidente
    protected $hidden = ['tracking_token'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Todo pedido novo ganha um token secreto de acompanhamento
        static::creating(function (Order $order) {
            if (empty($order->tracking_token)) {
                $order->tracking_token = Str::random(40);
            }
        });

        // E o primeiro registro do histórico (pedido recebido)
        static::created(function (Order $order) {
            $order->histories()->create([
                'from_status' => null,
                'to_status' => $order->status ?? OrderStatus::Pending,
            ]);
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->oldest()->oldest('id');
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function getFormattedTotalAttribute(): string
    {
        return 'R$ '.number_format((float) $this->total, 2, ',', '.');
    }

    public function getTrackingUrlAttribute(): string
    {
        return route('tracking.show', $this->tracking_token);
    }

    /** Bairro extraído do endereço ("Rua X, 10 - Bairro (complemento)"). */
    public function getNeighborhoodAttribute(): string
    {
        return Str::of((string) $this->customer_address)
            ->afterLast(' - ')
            ->before(' (')
            ->trim()
            ->toString();
    }

    /**
     * Muda o status validando a transição e registrando o horário.
     *
     * $viaDelivery só é true quando a mudança vem do próprio fluxo de entrega.
     *
     * @throws DomainException quando a transição não é permitida
     */
    public function transitionTo(
        OrderStatus $to,
        ?string $note = null,
        ?int $changedBy = null,
        bool $viaDelivery = false
    ): void {
        DB::transaction(function () use ($to, $note, $changedBy, $viaDelivery) {
            // Relê o pedido já travado, para evitar duas mudanças ao mesmo tempo
            $locked = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw new DomainException(
                    'Não é possível mudar o pedido de "'.$from->label().'" para "'.$to->label().'".'
                );
            }

            $delivery = $locked->delivery;

            if (! $viaDelivery
                && $delivery?->isActive()
                && in_array($to, [OrderStatus::OutForDelivery, OrderStatus::Delivered], true)) {
                throw new DomainException(
                    'Este pedido está no fluxo de entregadores. O status é atualizado pela própria entrega.'
                );
            }

            $payment = $locked->payment;

            // Pagamento antecipado (Pix) precisa estar aprovado antes de preparar
            if ($to === OrderStatus::Preparing
                && $payment
                && $payment->isPrepaid()
                && $payment->status !== PaymentStatus::Approved) {
                throw new DomainException(
                    'Aguardando a confirmação do pagamento antecipado para aceitar este pedido.'
                );
            }

            $locked->status = $to;
            $locked->save();

            $locked->histories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'note' => filled($note) ? trim($note) : null,
                'changed_by' => $changedBy,
            ]);

            // Dinheiro: o pagamento é recebido quando o pedido é entregue
            if ($to === OrderStatus::Delivered && $payment && $payment->status === PaymentStatus::Pending) {
                $payment->approve();
            }

            if ($to === OrderStatus::Cancelled) {
                // A entrega em andamento também é cancelada
                $locked->delivery()
                    ->whereIn('status', DeliveryStatus::activeValues())
                    ->update(['status' => DeliveryStatus::Cancelled->value]);

                // Pago vira reembolsado; pendente vira cancelado
                if ($payment) {
                    match ($payment->status) {
                        PaymentStatus::Approved => $payment->refund(),
                        PaymentStatus::Pending => $payment->cancel(),
                        default => null,
                    };
                }

                // O cupom volta a poder ser usado
                if ($locked->coupon_id) {
                    $locked->coupon?->release();
                }
            }
        });

        $this->refresh();
    }

    /**
     * Dados da linha do tempo mostrados ao cliente (sem dados pessoais).
     */
    public function trackingPayload(): array
    {
        $this->loadMissing('delivery.courier.user', 'payment');

        $histories = $this->relationLoaded('histories')
            ? $this->histories
            : $this->histories()->get();

        $reachedAt = [];
        foreach ($histories as $history) {
            $reachedAt[$history->to_status->value] ??= $history->created_at;
        }

        $flow = [
            OrderStatus::Pending,
            OrderStatus::Preparing,
            OrderStatus::OutForDelivery,
            OrderStatus::Delivered,
        ];

        $status = $this->status;
        $isCancelled = $status === OrderStatus::Cancelled;
        $currentIndex = array_search($status, $flow, true);

        $steps = [];

        foreach ($flow as $index => $step) {
            $at = $reachedAt[$step->value] ?? null;

            if ($isCancelled) {
                if (! $at) {
                    continue;
                }
                $state = 'done';
            } elseif ($index < $currentIndex) {
                $state = 'done';
            } elseif ($index === $currentIndex) {
                $state = $status === OrderStatus::Delivered ? 'done' : 'current';
            } else {
                $state = 'pending';
            }

            $steps[] = [
                'key' => $step->value,
                'label' => $step->trackingLabel(),
                'at' => $at?->format('d/m H:i'),
                'state' => $state,
            ];
        }

        $cancelReason = null;

        if ($isCancelled) {
            $cancelEntry = $histories->first(fn ($h) => $h->to_status === OrderStatus::Cancelled);
            $cancelReason = $cancelEntry?->note;

            $steps[] = [
                'key' => 'cancelled',
                'label' => OrderStatus::Cancelled->trackingLabel(),
                'at' => $cancelEntry?->created_at?->format('d/m H:i'),
                'state' => 'cancelled',
            ];
        }

        return [
            'status' => $status->value,
            'label' => $status->label(),
            'message' => $status->customerMessage(),
            'is_final' => $status->isFinal(),
            'cancel_reason' => $cancelReason,
            'delivery_note' => $isCancelled ? null : $this->deliveryNote(),
            'payment' => $this->paymentPayload(),
            'steps' => $steps,
        ];
    }

    /** Texto sobre o entregador para o cliente: só primeiro nome e veículo. */
    private function deliveryNote(): ?string
    {
        $delivery = $this->delivery;

        if (! $delivery) {
            return null;
        }

        $courier = $delivery->courier;
        $who = 'Um entregador';

        if ($courier && $courier->user) {
            $firstName = Str::of($courier->user->name)->trim()->before(' ')->toString();
            $who = $firstName.' ('.$courier->vehicleLabel().')';
        }

        return match ($delivery->status) {
            DeliveryStatus::Available => 'Estamos procurando um entregador para o seu pedido.',
            DeliveryStatus::Accepted => $who.' está indo buscar o seu pedido.',
            DeliveryStatus::PickedUp => $who.' está levando o seu pedido até você.',
            default => null,
        };
    }

    /** Situação do pagamento para o cliente (sem dados sensíveis). */
    private function paymentPayload(): ?array
    {
        $payment = $this->payment;

        if (! $payment) {
            return null;
        }

        $isPix = $payment->method === PaymentMethod::Pix;
        $pending = $payment->status === PaymentStatus::Pending;

        $headline = match (true) {
            $payment->status === PaymentStatus::Approved && $payment->isPrepaid() => 'Pagamento confirmado. Obrigado!',
            $payment->status === PaymentStatus::Approved => 'Pagamento recebido na entrega.',
            $pending && $payment->isPrepaid() => 'Aguardando o pagamento via '.$payment->method->label().'.',
            $pending => 'Pagamento na entrega: '.mb_strtolower($payment->method->label()).'.',
            $payment->status === PaymentStatus::Declined => 'Pagamento recusado.',
            $payment->status === PaymentStatus::Refunded => 'Pagamento reembolsado.',
            default => 'Pagamento cancelado.',
        };

        return [
            'method_label' => $payment->method->label(),
            'status' => $payment->status->value,
            'status_label' => $payment->status->label(),
            'is_prepaid' => $payment->isPrepaid(),
            'headline' => $headline,
            'amount' => number_format((float) $payment->amount, 2, ',', '.'),
            'change_for' => ($payment->needs_change && $payment->change_for !== null)
                ? number_format((float) $payment->change_for, 2, ',', '.')
                : null,
            'card' => $payment->card_last4
                ? trim(($payment->card_brand ?? 'Cartão').' final '.$payment->card_last4)
                : null,
            'pix_code' => ($isPix && $pending) ? $payment->pix_code : null,
            'can_simulate' => $isPix
                && $pending
                && $payment->gateway === 'simulated'
                && (bool) config('pedeai.payments.allow_simulation'),
        ];
    }
}
