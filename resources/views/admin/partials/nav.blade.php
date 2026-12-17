@php
    $navStatus = app(\App\Services\StoreHours::class)->status();
    $navStore = \App\Models\StoreSetting::current();

    $navItems = [
        ['label' => 'Pedidos', 'icon' => 'orders', 'route' => 'admin.orders.index', 'pattern' => 'admin.orders.*'],
        [
            'label' => 'Produtos',
            'icon' => 'package',
            'route' => 'admin.products.index',
            'pattern' => 'admin.products.*',
        ],
        [
            'label' => 'Categorias',
            'icon' => 'categories',
            'route' => 'admin.categories.index',
            'pattern' => 'admin.categories.*',
        ],
        [
            'label' => 'Entregas',
            'icon' => 'bike',
            'route' => 'admin.deliveries.index',
            'pattern' => 'admin.deliveries.*',
        ],
    ];

    $storeItems = [
        ['label' => 'Horários', 'icon' => 'clock', 'route' => 'admin.store.hours', 'pattern' => 'admin.store.hours*'],
        [
            'label' => 'Configurações',
            'icon' => 'settings',
            'route' => 'admin.store.settings',
            'pattern' => 'admin.store.settings*',
        ],
    ];
@endphp

<div class="admin-navigation" data-admin-navigation>

    <div class="admin-sidebar-overlay" id="admin-sidebar-overlay" hidden>
    </div>

    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Menu administrativo">

        {{-- Identidade visual --}}
        <div class="admin-sidebar-brand">

            <a href="{{ route('admin.dashboard') }}" class="admin-brand-link">

                <div class="admin-brand-logo">
                    @if ($navStore->logo_url)
                        <img src="{{ $navStore->logo_url }}" alt="{{ $navStore->name }}">
                    @else
                        <x-icon name="utensils" />
                    @endif
                </div>

                <div class="admin-brand-text">
                    <strong>{{ $navStore->name }}</strong>
                    <span>Painel administrativo</span>
                </div>

            </a>

            <button type="button" class="admin-sidebar-close" id="admin-sidebar-close" aria-label="Fechar menu">
                <x-icon name="close" />
            </button>

        </div>

        {{-- Navegação --}}
        <nav class="admin-sidebar-nav">

            <div class="admin-nav-group">

                <p class="admin-nav-label">
                    Gerenciamento
                </p>

                <a href="{{ route('admin.dashboard') }}"
                    class="admin-nav-link {{ request()->routeIs('admin.dashboard', 'admin.home') ? 'is-active' : '' }}"
                    @if (request()->routeIs('admin.dashboard', 'admin.home')) aria-current="page" @endif>

                    <x-icon name="dashboard" />

                    <span>Visão geral</span>

                </a>

                @foreach ($navItems as $item)
                    <a href="{{ route($item['route']) }}"
                        class="admin-nav-link {{ request()->routeIs($item['pattern']) ? 'is-active' : '' }}"
                        @if (request()->routeIs($item['pattern'])) aria-current="page" @endif>

                        <x-icon :name="$item['icon']" />

                        <span>{{ $item['label'] }}</span>

                    </a>
                @endforeach

                <div class="admin-nav-link admin-nav-disabled">
                    <x-icon name="chart" />
                    <span>Relatórios</span>
                    <small>Em breve</small>
                </div>

            </div>

            <div class="admin-nav-group">

                <p class="admin-nav-label">
                    Estabelecimento
                </p>

                @foreach ($storeItems as $item)
                    <a href="{{ route($item['route']) }}"
                        class="admin-nav-link {{ request()->routeIs($item['pattern']) ? 'is-active' : '' }}"
                        @if (request()->routeIs($item['pattern'])) aria-current="page" @endif>

                        <x-icon :name="$item['icon']" />

                        <span>{{ $item['label'] }}</span>

                    </a>
                @endforeach

                <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer" class="admin-nav-link">

                    <x-icon name="external" />

                    <span>Visualizar cardápio</span>

                </a>

            </div>

        </nav>

        {{-- Conta administrativa --}}
        <div class="admin-sidebar-footer">

            <div class="admin-profile">

                <div class="admin-profile-avatar">
                    <x-icon name="user" />
                </div>

                <div class="admin-profile-info">
                    <strong>Administrador</strong>
                    <span>Gerenciamento da loja</span>
                </div>

            </div>

            <form method="POST" action="{{ route('admin.logout') }}">

                @csrf

                <button type="submit" class="admin-logout-button">

                    <x-icon name="logout" />

                    <span>Sair da conta</span>

                </button>

            </form>

        </div>

    </aside>

    {{-- Barra superior --}}
    <header class="admin-topbar">

        <div class="admin-topbar-left">

            <button type="button" class="admin-menu-button" id="admin-menu-button" aria-label="Abrir menu"
                aria-controls="admin-sidebar" aria-expanded="false">

                <x-icon name="menu" />

            </button>

            <div class="admin-breadcrumb">
                <span>Administração</span>
                <x-icon name="chevron" />
                <strong>
                    @switch(true)
                        @case(request()->routeIs('admin.dashboard', 'admin.home'))
                            Visão geral
                        @break

                        @case(request()->routeIs('admin.orders.*'))
                            Pedidos
                        @break

                        @case(request()->routeIs('admin.products.*'))
                            Produtos
                        @break

                        @case(request()->routeIs('admin.categories.*'))
                            Categorias
                        @break

                        @case(request()->routeIs('admin.deliveries.*'))
                            Entregas
                        @break

                        @case(request()->routeIs('admin.store.hours*'))
                            Horários
                        @break

                        @case(request()->routeIs('admin.store.settings*'))
                            Configurações
                        @break

                        @default
                            Painel
                    @endswitch
                </strong>
            </div>

        </div>

        <div class="admin-topbar-right">

            <div class="admin-store-status">

                <span class="admin-store-badge {{ $navStatus['is_open'] ? 'is-open' : 'is-closed' }}">

                    <span class="admin-status-dot"></span>

                    {{ $navStatus['is_open'] ? 'Loja aberta' : 'Loja fechada' }}

                </span>

                <span class="admin-store-detail">

                    @if ($navStatus['mode'] === 'manual_open')
                        Modo manual
                    @elseif ($navStatus['mode'] === 'manual_closed')
                        Fechada manualmente
                    @elseif ($navStatus['mode'] === 'temporary_closed')
                        Abre {{ $navStatus['next_open'] }}
                    @elseif ($navStatus['is_open'] && $navStatus['closes_at'])
                        Fecha às {{ $navStatus['closes_at'] }}
                    @elseif (!$navStatus['is_open'] && $navStatus['next_open'])
                        Abre {{ $navStatus['next_open'] }}
                    @else
                        Modo automático
                    @endif

                </span>

            </div>

            <form method="POST" action="{{ route('admin.store.toggle') }}"
                @if ($navStatus['is_open']) onsubmit="return confirm('Fechar a loja? Novos pedidos ficam bloqueados. Os pedidos já feitos continuam normalmente.')" @endif>

                @csrf

                <button type="submit"
                    class="admin-store-toggle {{ $navStatus['is_open'] ? 'is-close-action' : 'is-open-action' }}">

                    <x-icon name="lock" />

                    {{ $navStatus['is_open'] ? 'Fechar loja' : 'Abrir loja' }}

                </button>

            </form>

        </div>

    </header>

</div>
