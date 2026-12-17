<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Available = 'available';
    case Accepted = 'accepted';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Aguardando entregador',
            self::Accepted => 'Entregador a caminho',
            self::PickedUp => 'Em rota',
            self::Delivered => 'Entregue',
            self::Cancelled => 'Cancelada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'yellow',
            self::Accepted => 'blue',
            self::PickedUp => 'purple',
            self::Delivered => 'green',
            self::Cancelled => 'red',
        };
    }

    /** Entrega ainda em andamento (não finalizada nem cancelada). */
    public function isActive(): bool
    {
        return in_array($this, [self::Available, self::Accepted, self::PickedUp], true);
    }

    /** @return array<int, string> */
    public static function activeValues(): array
    {
        return array_values(array_map(
            fn (self $status) => $status->value,
            array_filter(self::cases(), fn (self $status) => $status->isActive())
        ));
    }
}
