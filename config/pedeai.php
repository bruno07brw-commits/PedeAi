<?php

return [
    // Taxa de entrega fixa (usada na vitrine e no cálculo do pedido)
    'delivery_fee' => (float) env('DELIVERY_FEE', 5.00),

    // WhatsApp do estabelecimento: 55 + DDD + número, somente dígitos
    'whatsapp_number' => env('WHATSAPP_NUMBER', '5588999999999'),

    'payments' => [
        // Gateway usado nas cobranças. Hoje só existe o simulado (sandbox).
        'gateway' => env('PAYMENT_GATEWAY', 'simulated'),

        // Permite "simular" a aprovação do Pix na tela do cliente. NUNCA ligar em produção.
        'allow_simulation' => (bool) env('PAYMENTS_ALLOW_SIMULATION', env('APP_ENV', 'production') !== 'production'),
    ],
];
