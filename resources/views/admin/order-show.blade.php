@php
    $money = fn($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');

    $phone = preg_replace('/\D/', '', (string) $order->customer_phone);

    $formattedPhone = match (strlen($phone)) {
        11 => sprintf('(%s) %s-%s', substr($phone, 0, 2), substr($phone, 2, 5), substr($phone, 7)),
        10 => sprintf('(%s) %s-%s', substr($phone, 0, 2), substr($phone, 2, 4), substr($phone, 6)),
        default => $phone,
    };

    $paymentLabels = [
        'cash' => 'Dinheiro',
        'card' => 'Cartão',
        'pix' => 'Pix',
    ];

    $paymentMethod =
        $order->payment?->method->label() ?? ($paymentLabels[$order->payment_method] ?? $order->payment_method);

    $historyIcons = [
        'pending' => 'clock',
        'preparing' => 'utensils',
        'out_for_delivery' => 'bike',
        'delivered' => 'check',
        'cancelled' => 'close',
    ];
@endphp

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Pedido #{{ $order->id }} - PedeAí Admin</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="order-details-page min-h-screen bg-gray-100 text-gray-800 antialiased">

    @include('admin.partials.nav')

    <main class="order-details-container">

        {{-- Navegação --}}
        <a href="{{ route('admin.orders.index') }}" class="od-back">

            <x-icon name="back" />

            Voltar aos pedidos

        </a>

        {{-- Mensagens --}}
        @if (session('success'))
            <div class="od-alert od-alert-success" role="status">
                <x-icon name="check" />
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="od-alert od-alert-error" role="alert">
                <x-icon name="info" />
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Cabeçalho --}}
        <header class="od-heading">

            <div class="od-heading-identity">

                <div class="od-heading-icon">
                    <x-icon name="orders" />
                </div>

                <div>
                    <span class="od-eyebrow">
                        GERENCIAMENTO DE PEDIDOS
                    </span>

                    <h1>Pedido #{{ $order->id }}</h1>

                    <p>
                        <x-icon name="clock" />

                        Recebido em
                        {{ $order->created_at->format('d/m/Y \à\s H:i') }}
                    </p>
                </div>

            </div>

            <x-status-badge :status="$order->status" />

        </header>

        {{-- Indicadores --}}
        <section class="od-overview">

            <div class="od-overview-card">

                <div class="od-overview-icon orange">
                    <x-icon name="bag" />
                </div>

                <div>
                    <span>Total do pedido</span>
                    <strong>{{ $money($order->total) }}</strong>
                </div>

            </div>

            <div class="od-overview-card">

                <div class="od-overview-icon blue">
                    <x-icon name="package" />
                </div>

                <div>
                    <span>Quantidade de itens</span>
                    <strong>{{ $order->items->sum('quantity') }}</strong>
                </div>

            </div>

            <div class="od-overview-card">

                <div class="od-overview-icon green">
                    <x-icon name="card" />
                </div>

                <div>
                    <span>Forma de pagamento</span>
                    <strong>{{ $paymentMethod }}</strong>
                </div>

            </div>

            <div class="od-overview-card">

                <div class="od-overview-icon purple">
                    <x-icon name="bike" />
                </div>

                <div>
                    <span>Taxa de entrega</span>
                    <strong>{{ $money($order->delivery_fee) }}</strong>
                </div>

            </div>

        </section>

        <div class="od-layout">

            {{-- Coluna principal --}}
            <div class="od-main-column">

                {{-- Cliente --}}
                <section class="od-panel">

                    <div class="od-panel-heading">

                        <div class="od-panel-icon">
                            <x-icon name="user" />
                        </div>

                        <div>
                            <h2>Informações do cliente</h2>
                            <p>Dados de contato e entrega.</p>
                        </div>

                    </div>

                    <div class="od-customer-profile">

                        <div class="od-customer-avatar">
                            <x-icon name="user" />
                        </div>

                        <div>
                            <span>CLIENTE</span>
                            <h3>{{ $order->customer_name }}</h3>
                        </div>

                    </div>

                    <div class="od-customer-grid">

                        <div class="od-info-item">

                            <x-icon name="phone" />

                            <div>
                                <span>Telefone</span>

                                <a href="https://wa.me/55{{ $phone }}" target="_blank"
                                    rel="noopener noreferrer">

                                    {{ $formattedPhone }}

                                </a>
                            </div>

                        </div>

                        <div class="od-info-item">

                            <x-icon name="card" />

                            <div>
                                <span>Forma de pagamento</span>
                                <strong>{{ $paymentMethod }}</strong>
                            </div>

                        </div>

                        <div class="od-info-item od-info-address">

                            <x-icon name="pin" />

                            <div>
                                <span>Endereço de entrega</span>
                                <strong>{{ $order->customer_address }}</strong>
                            </div>

                        </div>

                    </div>

                    <div class="od-notes">

                        <x-icon name="info" />

                        <div>
                            <strong>Observações do cliente</strong>
                            <p>{{ $order->notes ?: 'Nenhuma observação.' }}</p>
                        </div>

                    </div>

                </section>

                {{-- Produtos --}}
                <section class="od-panel">

                    <div class="od-panel-heading">

                        <div class="od-panel-icon">
                            <x-icon name="bag" />
                        </div>

                        <div>
                            <h2>Produtos do pedido</h2>
                            <p>Itens e valores registrados na compra.</p>
                        </div>

                    </div>

                    <div class="od-products-table">

                        <div class="od-products-labels">
                            <span>Produto</span>
                            <span>Quantidade</span>
                            <span>Valor unitário</span>
                            <span>Total</span>
                        </div>

                        @foreach ($order->items as $item)
                            <div class="od-product-row">

                                <div class="od-product-identity">

                                    <div class="od-product-image">

                                        @if ($item->product?->image_url)
                                            <img src="{{ $item->product->image_url }}" alt="{{ $item->product_name }}"
                                                loading="lazy" decoding="async">
                                        @else
                                            <x-icon name="utensils" />
                                        @endif

                                    </div>

                                    <div>
                                        <strong>{{ $item->product_name }}</strong>
                                        <span>Item do pedido</span>
                                    </div>

                                </div>

                                <div class="od-product-quantity">

                                    <span class="od-mobile-label">Quantidade</span>

                                    <strong>{{ $item->quantity }}x</strong>

                                </div>

                                <div class="od-product-unit">

                                    <span class="od-mobile-label">Valor unitário</span>

                                    {{ $money($item->unit_price) }}

                                </div>

                                <div class="od-product-total">

                                    <span class="od-mobile-label">Total</span>

                                    <strong>{{ $money($item->total) }}</strong>

                                </div>

                            </div>
                        @endforeach

                    </div>

                    {{-- Resumo financeiro --}}
                    <div class="od-financial">

                        <h3>Resumo financeiro</h3>

                        <div class="od-financial-row">
                            <span>Subtotal dos produtos</span>
                            <strong>{{ $money($order->subtotal) }}</strong>
                        </div>

                        @if ((float) $order->discount_amount > 0)

                            <div class="od-financial-row od-discount">

                                <span>
                                    Desconto

                                    @if ($order->coupon_code)
                                        <small>{{ $order->coupon_code }}</small>
                                    @endif
                                </span>

                                <strong>
                                    - {{ $money($order->discount_amount) }}
                                </strong>

                            </div>

                        @endif

                        <div class="od-financial-row">
                            <span>Taxa de entrega</span>
                            <strong>{{ $money($order->delivery_fee) }}</strong>
                        </div>

                        <div class="od-financial-total">
                            <span>Total do pedido</span>
                            <strong>{{ $money($order->total) }}</strong>
                        </div>

                    </div>

                </section>

                {{-- Histórico --}}
                <section class="od-panel">

                    <div class="od-panel-heading">

                        <div class="od-panel-icon">
                            <x-icon name="clock" />
                        </div>

                        <div>
                            <h2>Histórico do pedido</h2>
                            <p>Registro das alterações realizadas.</p>
                        </div>

                    </div>

                    <ol class="od-timeline">

                        @forelse ($order->histories->reverse() as $history)
                            <li class="od-timeline-item">

                                <div class="od-timeline-marker {{ $history->to_status->value }}">

                                    <x-icon :name="$historyIcons[$history->to_status->value] ?? 'clock'" />

                                </div>

                                <div class="od-timeline-content">

                                    <div class="od-timeline-heading">

                                        <x-status-badge :status="$history->to_status" />

                                        @if ($loop->first)
                                            <span class="od-timeline-current">
                                                Mais recente
                                            </span>
                                        @endif

                                    </div>

                                    <time datetime="{{ $history->created_at->toIso8601String() }}">
                                        {{ $history->created_at->format('d/m/Y \à\s H:i:s') }}
                                    </time>

                                    <p>
                                        @if ($history->from_status)
                                            De "{{ $history->from_status->label() }}" ·
                                        @endif

                                        Por
                                        {{ $history->user?->name ?? ($history->from_status ? 'Sistema' : 'Cliente') }}
                                    </p>

                                    @if ($history->note)
                                        <div class="od-timeline-note">
                                            {{ $history->note }}
                                        </div>
                                    @endif

                                </div>

                            </li>

                        @empty

                            <p class="od-empty-history">
                                Nenhuma alteração registrada.
                            </p>
                        @endforelse

                    </ol>

                </section>

            </div>

            {{-- Coluna lateral --}}
            <aside class="od-side-column">

                {{-- Gerenciamento --}}
                <section class="od-panel">

                    <div class="od-panel-heading">

                        <div class="od-panel-icon">
                            <x-icon name="settings" />
                        </div>

                        <div>
                            <h2>Gerenciar pedido</h2>
                            <p>Pagamento, status e entrega.</p>
                        </div>

                    </div>

                    <div class="od-management">

                        @include('admin.partials.order-actions', [
                            'order' => $order,
                        ])

                    </div>

                </section>

                {{-- Acompanhamento --}}
                <section class="od-panel">

                    <div class="od-panel-heading">

                        <div class="od-panel-icon">
                            <x-icon name="link" />
                        </div>

                        <div>
                            <h2>Acompanhamento</h2>
                            <p>Compartilhe o andamento do pedido.</p>
                        </div>

                    </div>

                    <div class="od-tracking-info">

                        <x-icon name="lock" />

                        <p>
                            Este link é exclusivo do pedido.
                            Compartilhe somente com o cliente.
                        </p>

                    </div>

                    <label for="tracking-url" class="od-tracking-label">
                        Link de acompanhamento
                    </label>

                    <input id="tracking-url" class="od-tracking-input" type="text" readonly
                        value="{{ $order->tracking_url }}">

                    <div class="od-tracking-actions">

                        <button id="copy-tracking" type="button" class="od-copy-button">

                            <x-icon name="link" />

                            <span>Copiar link</span>

                        </button>

                        <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer"
                            class="od-open-button">

                            <x-icon name="external" />

                            Abrir

                        </a>

                    </div>

                    <p id="tracking-feedback" class="od-tracking-feedback" role="status" aria-live="polite"></p>

                </section>

            </aside>

        </div>

    </main>

    <script>
        document.getElementById('copy-tracking').addEventListener('click', async function() {
            const input = document.getElementById('tracking-url');
            const feedback = document.getElementById('tracking-feedback');

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(input.value);
                } else {
                    input.select();

                    if (!document.execCommand('copy')) {
                        throw new Error('Não foi possível copiar.');
                    }
                }

                feedback.textContent = 'Link copiado com sucesso!';
                feedback.dataset.state = 'success';

            } catch (error) {
                input.select();

                feedback.textContent = 'Selecione e copie o link manualmente.';
                feedback.dataset.state = 'error';
            }
        });
    </script>

</body>

</html>
