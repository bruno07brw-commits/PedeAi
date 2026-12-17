<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Visão geral - PedeAí</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="dashboard-page">

    @include('admin.partials.nav')

    <main class="dashboard-container">

        <header class="dashboard-heading">
            <div>
                <span class="dashboard-eyebrow">
                    PAINEL ADMINISTRATIVO
                </span>

                <h1>Visão geral</h1>

                <p>
                    Acompanhe o desempenho do seu estabelecimento.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.dashboard') }}">

                <select name="period" class="dashboard-period" aria-label="Período" onchange="this.form.submit()">

                    @foreach ([7, 15, 30, 90] as $period)
                        <option value="{{ $period }}" @selected($days === $period)>
                            Últimos {{ $period }} dias
                        </option>
                    @endforeach

                </select>
            </form>
        </header>

        @php
            $cards = [
                [
                    'label' => 'Faturamento',
                    'value' => 'R$ ' . number_format($stats['revenue'], 2, ',', '.'),
                    'icon' => 'cash',
                    'color' => 'green',
                    'description' => 'Pagamentos aprovados',
                ],
                [
                    'label' => 'Total de pedidos',
                    'value' => $stats['orders'],
                    'icon' => 'orders',
                    'color' => 'orange',
                    'description' => 'Pedidos no período',
                ],
                [
                    'label' => 'Ticket médio',
                    'value' => 'R$ ' . number_format($stats['ticket'], 2, ',', '.'),
                    'icon' => 'chart',
                    'color' => 'blue',
                    'description' => 'Valor médio por pedido pago',
                ],
                [
                    'label' => 'Entregues',
                    'value' => $stats['delivered'],
                    'icon' => 'check',
                    'color' => 'green',
                    'description' => 'Pedidos entregues',
                ],
                [
                    'label' => 'Pendentes',
                    'value' => $stats['pending'],
                    'icon' => 'clock',
                    'color' => 'yellow',
                    'description' => 'Aguardando atendimento',
                ],
                [
                    'label' => 'Cancelados',
                    'value' => $stats['cancelled'],
                    'icon' => 'close',
                    'color' => 'red',
                    'description' => 'Pedidos cancelados',
                ],
            ];
        @endphp

        <section class="dashboard-stats">

            @foreach ($cards as $card)
                <article class="dashboard-stat">

                    <div class="dashboard-stat-top">

                        <span class="dashboard-stat-icon {{ $card['color'] }}">
                            <x-icon :name="$card['icon']" />
                        </span>

                        <span class="dashboard-stat-period">
                            {{ $days }} dias
                        </span>

                    </div>

                    <p>{{ $card['label'] }}</p>

                    <strong>{{ $card['value'] }}</strong>

                    <small>{{ $card['description'] }}</small>

                </article>
            @endforeach

        </section>

        <section class="dashboard-charts">

            <article class="dashboard-panel">

                <div class="dashboard-panel-heading">
                    <h2>Faturamento por dia</h2>
                    <p>Valores recebidos no período selecionado.</p>
                </div>

                <div class="dashboard-chart">
                    <canvas id="revenueChart" role="img" aria-label="Gráfico de faturamento diário">
                    </canvas>
                </div>

            </article>

            <article class="dashboard-panel">

                <div class="dashboard-panel-heading">
                    <h2>Situação dos pedidos</h2>
                    <p>Distribuição por status.</p>
                </div>

                <div class="dashboard-chart">
                    <canvas id="statusChart" role="img" aria-label="Distribuição dos pedidos">
                    </canvas>
                </div>

            </article>

        </section>

        <section class="dashboard-secondary">

            <article class="dashboard-panel">

                <div class="dashboard-panel-heading">
                    <h2>Produtos mais vendidos</h2>
                    <p>Ranking por quantidade vendida.</p>
                </div>

                <div class="dashboard-ranking">

                    @forelse ($topProducts as $product)
                        <div class="dashboard-ranking-item">

                            <span class="dashboard-ranking-position">
                                {{ $loop->iteration }}
                            </span>

                            <div class="dashboard-ranking-info">

                                <strong>{{ $product->product_name }}</strong>

                                <small>
                                    {{ (int) $product->quantity_sold }}
                                    unidades vendidas
                                </small>

                                <div class="dashboard-ranking-track">
                                    <div
                                        style="width: {{ ($product->quantity_sold / max(1, $topProducts->first()->quantity_sold)) * 100 }}%">
                                    </div>
                                </div>

                            </div>

                            <span class="dashboard-ranking-value">
                                R$ {{ number_format((float) $product->revenue, 2, ',', '.') }}
                            </span>

                        </div>

                    @empty

                        <div class="dashboard-empty">
                            <x-icon name="package" />
                            <p>Nenhuma venda registrada no período.</p>
                        </div>
                    @endforelse

                </div>

            </article>

            <article class="dashboard-panel">

                <div class="dashboard-panel-heading">
                    <h2>Formas de pagamento</h2>
                    <p>Valores recebidos por modalidade.</p>
                </div>

                <div class="dashboard-chart">
                    <canvas id="paymentChart" role="img" aria-label="Valores por forma de pagamento">
                    </canvas>
                </div>

            </article>

        </section>

        <section class="dashboard-panel">

            <div class="dashboard-table-heading">

                <div class="dashboard-panel-heading">
                    <h2>Pedidos recentes</h2>
                    <p>Acompanhe os últimos pedidos recebidos.</p>
                </div>

                <a href="{{ route('admin.orders.index') }}" class="dashboard-link">
                    Ver todos os pedidos
                    <x-icon name="chevron" />
                </a>

            </div>

            <div class="dashboard-table-wrap">

                <table class="dashboard-table">

                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Data</th>
                            <th>Pagamento</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Ações</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($recentOrders as $order)
                            <tr>
                                <td>
                                    <strong>#{{ $order->id }}</strong>
                                </td>

                                <td>{{ $order->customer_name }}</td>

                                <td>
                                    {{ $order->created_at->format('d/m/Y H:i') }}
                                </td>

                                <td>
                                    {{ $order->payment?->method?->label() ?? 'Não informado' }}
                                </td>

                                <td>
                                    <span class="dashboard-status {{ $order->status->value }}">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>

                                <td class="dashboard-table-total">
                                    {{ $order->formatted_total }}
                                </td>

                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="dashboard-details">
                                        Detalhes
                                    </a>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="7" class="dashboard-empty">
                                    Nenhum pedido encontrado.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>

    </main>

    <script id="dashboard-data" type="application/json">
        {!! json_encode($charts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}
    </script>

</body>

</html>
