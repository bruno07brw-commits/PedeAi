<?php

namespace App\Payments;

use App\Models\Payment;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Cobra um pagamento já gravado como pendente.
     *
     * $card existe só em memória: NUNCA grave nem registre em log.
     *
     * @param  array{number?: string, name?: string, expiry?: string, cvv?: string}  $card
     */
    public function charge(Payment $payment, array $card = []): GatewayResult;
}
