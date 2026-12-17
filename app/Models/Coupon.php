<?php

namespace App\Models;

use App\Enums\OrderStatus;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Coupon extends Model
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'min_order',
        'max_discount',
        'usage_limit',
        'per_customer_limit',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'per_customer_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Coupon $coupon) {
            $coupon->code = static::normalize((string) $coupon->code);
        });
    }

    /** Maiúsculas e sem espaços: "bem vindo 10" vira "BEMVINDO10". */
    public static function normalize(string $code): string
    {
        return Str::upper(preg_replace('/\s+/', '', trim($code)));
    }

    public static function findByCode(string $code): ?self
    {
        $code = static::normalize($code);

        return $code === '' ? null : static::query()->where('code', $code)->first();
    }

    /** Valor do desconto sobre o subtotal (a taxa de entrega não entra). */
    public function discountFor(float $subtotal): float
    {
        $discount = $this->type === self::TYPE_PERCENT
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->type === self::TYPE_PERCENT && $this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $subtotal), 2);
    }

    /**
     * @throws DomainException com a mensagem que o cliente vai ver
     */
    public function assertUsable(float $subtotal, ?string $phone = null): void
    {
        if (! $this->is_active) {
            throw new DomainException('Este cupom está desativado.');
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            throw new DomainException('Este cupom ainda não está válido.');
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            throw new DomainException('Este cupom expirou.');
        }

        if ($subtotal < (float) $this->min_order) {
            throw new DomainException(
                'Este cupom exige um pedido mínimo de R$ '.number_format((float) $this->min_order, 2, ',', '.').'.'
            );
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            throw new DomainException('Este cupom atingiu o limite de usos.');
        }

        if ($phone !== null && $this->per_customer_limit !== null) {
            $uses = Order::query()
                ->where('coupon_id', $this->id)
                ->where('customer_phone', $phone)
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->count();

            if ($uses >= $this->per_customer_limit) {
                throw new DomainException('Você já usou este cupom o número máximo de vezes.');
            }
        }
    }

    /**
     * Reserva um uso. O UPDATE condicional é atômico: dois pedidos ao mesmo
     * tempo nunca passam do limite.
     *
     * @throws DomainException
     */
    public function claim(): void
    {
        $claimed = static::query()
            ->whereKey($this->getKey())
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->increment('used_count');

        if ($claimed === 0) {
            throw new DomainException('Este cupom atingiu o limite de usos ou foi desativado.');
        }
    }

    /** Devolve um uso (pedido cancelado ou pagamento recusado). */
    public function release(): void
    {
        static::query()
            ->whereKey($this->getKey())
            ->where('used_count', '>', 0)
            ->decrement('used_count');
    }

    public function describe(): string
    {
        if ($this->type === self::TYPE_PERCENT) {
            return rtrim(rtrim(number_format((float) $this->value, 2, ',', ''), '0'), ',').'% de desconto';
        }

        return 'R$ '.number_format((float) $this->value, 2, ',', '.').' de desconto';
    }
}
