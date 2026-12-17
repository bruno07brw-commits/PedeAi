<?php

namespace App\Payments;

use RuntimeException;

class PaymentGatewayFactory
{
    public static function make(): PaymentGateway
    {
        return match (config('pedeai.payments.gateway')) {
            'simulated' => new SimulatedGateway,
            // Futuro: 'mercadopago' => new MercadoPagoGateway(config('services.mercadopago.access_token')),
            default => throw new RuntimeException('Gateway de pagamento não configurado.'),
        };
    }
}
