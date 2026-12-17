@props(['order'])

@php
    $money = fn($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');

    $paymentLabels = [
        'cash' => 'Dinheiro',
        'card' => 'Cartão',
        'credit_card' => 'Cartão de crédito',
        'debit_card' => 'Cartão de débito',
        'pix' => 'Pix',
    ];

    $paymentIcons = [
        'cash' => 'cash',
        'card' => 'card',
        'credit_card' => 'card',
        'debit_card' => 'card',
        'pix' => 'pix',
    ];

    $method = $order->payment?->method->value ?? $order->payment_method;

    $phone = preg_replace('/\D/', '', (string) $order->customer_phone);

    $formattedPhone = match (strlen($phone)) {
        11 => sprintf('(%s) %s-%s', substr($phone, 0, 2), substr($phone, 2, 5), substr($phone, 7)),
        10 => sprintf('(%s) %s-%s', substr($phone, 0, 2), substr($phone, 2, 4), substr($phone, 6)),
        default => $phone,
    };
@endphp

<article class="order-card order-card--{{ $order->status->value }}" data-order-id="{{ $order->id }}">

    {{-- Cabeçalho --}}
    <header class="order-card-header">

        <div class="order-card-identity">

            <div class="order-card-icon">
                <x-icon name="orders" />
            </div>

            <div>
                <h3>Pedido #{{ $order->id }}</h3>

                <span class="order-card-date">
                    <x-icon name="clock" />
                    {{ $order->created_at->format('d/m/Y \à\s H:i') }}
                </span>
            </div>

        </div>

        <x-status-badge :status="$order->status" />

    </header>

    {{-- Cliente --}}
    <section class="order-card-customer">

        <div class="order-customer-avatar">
            <x-icon name="user" />
        </div>

        <div class="order-customer-info">

            <span>CLIENTE</span>

            <strong>{{ $order->customer_name }}</strong>

            <a href="https://wa.me/55{{ $phone }}" target="_blank" rel="noopener noreferrer"
                class="order-customer-phone">

                <x-icon name="phone" />

                {{ $formattedPhone }}

            </a>

        </div>

    </section>

    {{-- Endereço e pagamento --}}
    <div class="order-card-information">

        <div class="order-info-row">

            <span class="order-info-icon">
                <x-icon name="pin" />
            </span>

            <div>
                <span>Endereço de entrega</span>
                <p>{{ $order->customer_address }}</p>
            </div>

        </div>

        <div class="order-info-row">

            <span class="order-info-icon">
                <x-icon :name="$paymentIcons[$method] ?? 'card'" />
            </span>

            <div>
                <span>Forma de pagamento</span>

                <p>
                    {{ $order->payment?->method->label() ?? ($paymentLabels[$method] ?? $method) }}
                </p>
            </div>

        </div>

    </div>

    @if ($order->notes)
        <div class="order-card-notes">

            <x-icon name="info" />

            <div>
                <strong>Observações do cliente</strong>
                <p>{{ $order->notes }}</p>
            </div>

        </div>
    @endif

    {{-- Produtos e valores --}}
    <section class="order-card-products">

        <div class="order-products-heading">

            <h4>
                <x-icon name="bag" />
                Itens do pedido
            </h4>

            <span>
                {{ $order->items->sum('quantity') }} un.
            </span>

        </div>

        <ul class="order-products-list">

            @foreach ($order->items as $item)
                <li class="order-product-row">

                    <div class="order-product-image">

                        @if ($item->product?->image_url)
                            <img src="{{ $item->product->image_url }}" alt="{{ $item->product_name }}" loading="lazy"
                                decoding="async">
                        @else
                            <x-icon name="utensils" />
                        @endif

                    </div>

                    <div class="order-product-info">

                        <strong>{{ $item->product_name }}</strong>

                        <span>
                            {{ $item->quantity }}x
                            {{ $money($item->unit_price) }}
                        </span>

                    </div>

                    <strong class="order-product-price">
                        {{ $money($item->total) }}
                    </strong>

                </li>
            @endforeach

        </ul>

        <div class="order-financial-summary">

            <div class="order-financial-row">
                <span>Subtotal</span>
                <strong>{{ $money($order->subtotal) }}</strong>
            </div>

            @if ((float) $order->discount_amount > 0)

                <div class="order-financial-row order-discount">

                    <span>
                        Desconto

                        @if ($order->coupon_code)
                            ({{ $order->coupon_code }})
                        @endif
                    </span>

                    <strong>
                        - {{ $money($order->discount_amount) }}
                    </strong>

                </div>

            @endif

            <div class="order-financial-row">
                <span>Taxa de entrega</span>
                <strong>{{ $money($order->delivery_fee) }}</strong>
            </div>

            <div class="order-financial-total">
                <span>Total do pedido</span>
                <strong>{{ $money($order->total) }}</strong>
            </div>

        </div>

    </section>

    {{-- Ações existentes --}}
    <div class="order-card-actions">

        @include('admin.partials.order-actions', [
            'order' => $order,
        ])

    </div>

    {{-- Detalhes --}}
    <footer class="order-card-footer">

        <a href="{{ route('admin.orders.show', $order) }}" class="order-details-button">

            <x-icon name="orders" />

            Ver detalhes e histórico

            <x-icon name="chevron" />

        </a>

    </footer>

</article>
