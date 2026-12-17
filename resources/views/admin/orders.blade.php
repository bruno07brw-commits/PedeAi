@php
    // Faixa colorida no topo de cada pedido (classes por extenso para o Tailwind gerar o CSS)
    $accent = [
        'yellow' => 'border-t-yellow-400',
        'blue' => 'border-t-blue-500',
        'purple' => 'border-t-purple-500',
        'green' => 'border-t-green-500',
        'red' => 'border-t-red-500',
    ];

    $payments = [
        'cash' => '💵 Dinheiro',
        'card' => '💳 Cartão',
        'pix' => '📲 Pix',
    ];

    $money = fn($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');

    $phone = function (string $digits) {
        if (strlen($digits) === 11) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7));
        }
        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6));
        }
        return $digits;
    };
@endphp
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Pedidos - PedeAí Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="orders-page min-h-screen bg-gray-100 text-gray-800 antialiased">

    @include('admin.partials.nav')

    <main class="orders-container" id="orders-live-page" data-updates-url="{{ route('admin.orders.updates') }}">

        @if (session('success'))
            <div
                class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Filtros por status --}}
        {{-- Cabeçalho da central de pedidos --}}
        <div class="orders-heading">

            <div>
                <span class="orders-eyebrow">
                    GERENCIAMENTO DE VENDAS
                </span>

                <h1>Central de pedidos</h1>

                <p>
                    Acompanhe e gerencie os pedidos do seu estabelecimento.
                </p>
            </div>
            <div class="orders-live-controls">

                <div class="orders-live" id="orders-connection" data-state="loading">

                    <span class="orders-live-dot"></span>

                    <span id="orders-connection-text">
                        Conectando...
                    </span>

                </div>

                <button type="button" id="orders-sound-toggle" class="orders-sound-button" aria-pressed="false">

                    <x-icon name="bell" />

                    <span id="orders-sound-label">
                        Ativar som
                    </span>

                </button>

                <button type="button" id="orders-refresh" class="orders-refresh-button">

                    Atualizar agora

                </button>

            </div>

        </div>

        {{-- Indicadores --}}
        @php
            $orderIndicators = [
                [
                    'label' => 'Todos os pedidos',
                    'value' => $counts->sum(),
                    'icon' => 'orders',
                    'color' => 'orange',
                    'status' => '',
                ],
                [
                    'label' => 'Pendentes',
                    'value' => $counts['pending'] ?? 0,
                    'icon' => 'clock',
                    'color' => 'yellow',
                    'status' => 'pending',
                ],
                [
                    'label' => 'Em preparo',
                    'value' => $counts['preparing'] ?? 0,
                    'icon' => 'utensils',
                    'color' => 'blue',
                    'status' => 'preparing',
                ],
                [
                    'label' => 'Em entrega',
                    'value' => $counts['out_for_delivery'] ?? 0,
                    'icon' => 'bike',
                    'color' => 'purple',
                    'status' => 'out_for_delivery',
                ],
                [
                    'label' => 'Entregues',
                    'value' => $counts['delivered'] ?? 0,
                    'icon' => 'check',
                    'color' => 'green',
                    'status' => 'delivered',
                ],
                [
                    'label' => 'Cancelados',
                    'value' => $counts['cancelled'] ?? 0,
                    'icon' => 'close',
                    'color' => 'red',
                    'status' => 'cancelled',
                ],
            ];
        @endphp

        <section class="orders-indicators">

            @foreach ($orderIndicators as $indicator)
                @php
                    $active = ($currentStatus?->value ?? '') === $indicator['status'];

                    $indicatorQuery = request()->except(['page', 'status']);

                    if ($indicator['status'] !== '') {
                        $indicatorQuery['status'] = $indicator['status'];
                    }
                @endphp

                <a href="{{ route('admin.orders.index', $indicatorQuery) }}"
                    class="orders-indicator {{ $active ? 'is-active' : '' }}"
                    @if ($active) aria-current="true" @endif>

                    <div class="orders-indicator-top">

                        <span class="orders-indicator-icon {{ $indicator['color'] }}">
                            <x-icon :name="$indicator['icon']" />
                        </span>

                        @if ($active)
                            <span class="orders-indicator-selected">
                                Selecionado
                            </span>
                        @endif

                    </div>

                    <span class="orders-indicator-label">
                        {{ $indicator['label'] }}
                    </span>

                    <strong>{{ (int) $indicator['value'] }}</strong>

                </a>
            @endforeach

        </section>

        {{-- Pesquisa e filtros --}}
        <section class="orders-filter-panel">

            <div class="orders-filter-heading">

                <div>
                    <h2>Pesquisar pedidos</h2>
                    <p>Encontre rapidamente o pedido desejado.</p>
                </div>

                <x-icon name="search" />

            </div>

            <form method="GET" action="{{ route('admin.orders.index') }}" class="orders-filter-form"
                id="orders-filter-form">

                @if ($currentStatus)
                    <input type="hidden" name="status" value="{{ $currentStatus->value }}">
                @endif

                <div class="orders-search-field">

                    <label for="orders-search">
                        Buscar pedido
                    </label>

                    <div class="orders-search-input">

                        <x-icon name="search" />

                        <input type="search" id="orders-search" name="search" value="{{ $search }}"
                            maxlength="100" placeholder="Número, cliente ou telefone...">

                    </div>

                </div>

                <div class="orders-filter-field">

                    <label for="orders-period">Período</label>

                    <select name="period" id="orders-period">

                        <option value="">Todo o período</option>

                        <option value="today" @selected($period === 'today')>
                            Hoje
                        </option>

                        @foreach ([7, 15, 30, 90] as $days)
                            <option value="{{ $days }}" @selected($period === (string) $days)>
                                Últimos {{ $days }} dias
                            </option>
                        @endforeach

                    </select>

                </div>

                <div class="orders-filter-field">

                    <label for="orders-payment">
                        Forma de pagamento
                    </label>

                    <select name="payment" id="orders-payment">

                        <option value="">Todas as formas</option>

                        @foreach ($paymentMethods as $method)
                            <option value="{{ $method->value }}" @selected($payment === $method->value)>
                                {{ $method->label() }}
                            </option>
                        @endforeach

                    </select>

                </div>

                <div class="orders-filter-field">

                    <label for="orders-payment-status">
                        Situação do pagamento
                    </label>

                    <select name="payment_status" id="orders-payment-status">

                        <option value="">Todas as situações</option>

                        @foreach ($paymentStatuses as $paymentState)
                            <option value="{{ $paymentState->value }}" @selected($paymentStatus === $paymentState->value)>
                                {{ $paymentState->label() }}
                            </option>
                        @endforeach

                    </select>

                </div>

                <div class="orders-filter-actions">

                    <button type="submit" class="orders-filter-button">

                        <x-icon name="search" />
                        Filtrar pedidos

                    </button>

                    <a href="{{ route('admin.orders.index') }}" class="orders-filter-clear">

                        Limpar filtros

                    </a>

                </div>

            </form>

        </section>

        {{-- Resultado da pesquisa --}}
        <div id="orders-results-region">

            <div class="orders-results-heading">

                <div>

                    <h2>
                        {{ $currentStatus?->label() ?? 'Todos os pedidos' }}
                    </h2>

                    <p>
                        {{ $orders->total() }}
                        {{ $orders->total() === 1 ? 'pedido encontrado' : 'pedidos encontrados' }}
                    </p>

                </div>

                <span class="orders-sort-label">
                    Mais recentes primeiro
                </span>

            </div>

            @if ($orders->isEmpty())
                {{-- Listagem de pedidos --}}


                <div class="orders-empty-state">

                    <div class="orders-empty-icon">
                        <x-icon name="orders" />
                    </div>

                    <h3>Nenhum pedido encontrado</h3>

                    <p>
                        Não encontramos pedidos que correspondam aos filtros selecionados.
                    </p>

                    <a href="{{ route('admin.orders.index') }}" class="orders-filter-clear">

                        Limpar filtros

                    </a>

                </div>
            @else
                <div class="orders-grid" id="orders-list">

                    @foreach ($orders as $order)
                        <x-admin.order-card :order="$order" />
                    @endforeach

                </div>

                <div class="orders-pagination">

                    {{ $orders->links() }}

                </div>


            @endif

        </div>

        <div id="orders-notifications" class="orders-notifications" role="status" aria-live="polite">
        </div>

    </main>


</body>

</html>
