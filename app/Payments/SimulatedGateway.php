<?php

namespace App\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Str;

class SimulatedGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulated';
    }

    public function charge(Payment $payment, array $card = []): GatewayResult
    {
        $reference = 'SIM-'.strtoupper(Str::random(12));

        if ($payment->method === PaymentMethod::Pix) {
            return new GatewayResult(
                status: PaymentStatus::Pending,
                reference: $reference,
                pixCode: 'PIX-SIMULADO-'.$reference.'-VALOR-'.number_format((float) $payment->amount, 2, '.', ''),
            );
        }

        // Do cartão, só a bandeira e os 4 últimos dígitos saem daqui
        $number = preg_replace('/\D+/', '', (string) ($card['number'] ?? ''));
        $last4 = substr($number, -4);
        $brand = $this->brand($number);

        return match ($last4) {
            '0002' => new GatewayResult(
                status: PaymentStatus::Declined,
                reference: $reference,
                failureReason: 'Cartão recusado pelo emissor (simulado).',
                cardBrand: $brand,
                cardLast4: $last4,
            ),
            '9995' => new GatewayResult(
                status: PaymentStatus::Declined,
                reference: $reference,
                failureReason: 'Saldo insuficiente (simulado).',
                cardBrand: $brand,
                cardLast4: $last4,
            ),
            default => new GatewayResult(
                status: PaymentStatus::Approved,
                reference: $reference,
                cardBrand: $brand,
                cardLast4: $last4,
            ),
        };
    }

    private function brand(string $number): string
    {
        return match (true) {
            (bool) preg_match('/^(636368|438935|504175|451416|636297|5067|4576|4011)/', $number) => 'Elo',
            str_starts_with($number, '4') => 'Visa',
            (bool) preg_match('/^(5[1-5]|2[2-7])/', $number) => 'Mastercard',
            (bool) preg_match('/^3[47]/', $number) => 'Amex',
            default => 'Cartão',
        };
    }
}
