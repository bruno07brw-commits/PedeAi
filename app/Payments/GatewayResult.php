<?php

namespace App\Payments;

use App\Enums\PaymentStatus;

final class GatewayResult
{
    public function __construct(
        public readonly PaymentStatus $status,
        public readonly ?string $reference = null,
        public readonly ?string $pixCode = null,
        public readonly ?string $failureReason = null,
        public readonly ?string $cardBrand = null,
        public readonly ?string $cardLast4 = null,
    ) {}
}
