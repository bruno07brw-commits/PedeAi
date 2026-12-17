<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Preparing => 'Em preparo',
            self::OutForDelivery => 'Saiu para entrega',
            self::Delivered => 'Entregue',
            self::Cancelled => 'Cancelado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'yellow',
            self::Preparing => 'blue',
            self::OutForDelivery => 'purple',
            self::Delivered => 'green',
            self::Cancelled => 'red',
        };
    }

    /**
     * Status para os quais este pedido pode ir a partir do status atual.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Preparing, self::Cancelled],
            self::Preparing => [self::OutForDelivery, self::Cancelled],
            self::OutForDelivery => [self::Delivered, self::Cancelled],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /** Texto do botão que leva o pedido para este status (painel admin). */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Pending => 'Voltar para pendente',
            self::Preparing => 'Aceitar pedido',
            self::OutForDelivery => 'Saiu para entrega',
            self::Delivered => 'Marcar como entregue',
            self::Cancelled => 'Cancelar pedido',
        };
    }

    /** Nome da etapa na linha do tempo do cliente. */
    public function trackingLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pedido recebido',
            self::Preparing => 'Em preparo',
            self::OutForDelivery => 'Saiu para entrega',
            self::Delivered => 'Entregue',
            self::Cancelled => 'Pedido cancelado',
        };
    }

    /** Mensagem mostrada ao cliente. */
    public function customerMessage(): string
    {
        return match ($this) {
            self::Pending => 'Recebemos seu pedido! Aguarde a confirmação do restaurante.',
            self::Preparing => 'Seu pedido foi aceito e está sendo preparado.',
            self::OutForDelivery => 'Seu pedido saiu para entrega e logo chega até você.',
            self::Delivered => 'Pedido entregue. Bom apetite!',
            self::Cancelled => 'Seu pedido foi cancelado.',
        };
    }
}
