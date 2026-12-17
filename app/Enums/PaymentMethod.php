<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Pix = 'pix';
    case CreditCard = 'credit_card';
    case DebitCard = 'debit_card';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Pix => 'Pix',
            self::CreditCard => 'Cartão de crédito',
            self::DebitCard => 'Cartão de débito',
            self::Cash => 'Dinheiro',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pix => '📲',
            self::CreditCard, self::DebitCard => '💳',
            self::Cash => '💵',
        };
    }

    /** Pago antes da entrega (online). Dinheiro é pago na entrega. */
    public function isPrepaid(): bool
    {
        return $this !== self::Cash;
    }

    public function isCard(): bool
    {
        return in_array($this, [self::CreditCard, self::DebitCard], true);
    }

    /** Valor gravado em orders.payment_method (compatível com as telas antigas). */
    public function orderColumnValue(): string
    {
        return match ($this) {
            self::Pix => 'pix',
            self::CreditCard, self::DebitCard => 'card',
            self::Cash => 'cash',
        };
    }
}
