<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">

    <title>Produtos - PedeAí Admin</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="admin-catalog antialiased">

    @include('admin.partials.nav')

    <main class="catalog-container catalog-modern">

        @if (session('success'))
            <div class="catalog-alert" role="status">
                <x-icon name="check" />
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="catalog-alert catalog-alert-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Cabeçalho --}}

        <header class="catalog-heading">

            <div>

                <span class="catalog-eyebrow">
                    GERENCIAMENTO DO CARDÁPIO
                </span>

                <h1>Produtos</h1>

                <p>
                    Gerencie os produtos, preços e disponibilidade do seu estabelecimento.
                </p>

            </div>

            <div class="catalog-heading-actions">

                <a href="{{ route('admin.categories.index') }}" class="catalog-action">

                    <x-icon name="categories" />

                    Categorias

                </a>

                <a href="{{ route('admin.products.create') }}" class="catalog-button">

                    <x-icon name="plus" />

                    Novo produto

                </a>

            </div>

        </header>

        {{-- Indicadores --}}

        @php
            $indicators = [
                [
                    'label' => 'Total de produtos',
                    'value' => $stats['total'],
                    'icon' => 'package',
                    'theme' => 'orange',
                    'description' => 'Produtos cadastrados',
                ],
                [
                    'label' => 'Disponíveis',
                    'value' => $stats['available'],
                    'icon' => 'check',
                    'theme' => 'green',
                    'description' => 'Marcados como disponíveis',
                ],
                [
                    'label' => 'Indisponíveis',
                    'value' => $stats['unavailable'],
                    'icon' => 'close',
                    'theme' => 'red',
                    'description' => 'Produtos desativados',
                ],
                [
                    'label' => 'Sem fotografia',
                    'value' => $stats['without_image'],
                    'icon' => 'info',
                    'theme' => 'yellow',
                    'description' => 'Precisam de uma imagem',
                ],
            ];
        @endphp

        <section class="catalog-stats" aria-label="Indicadores de produtos">

            @foreach ($indicators as $indicator)
                @php
                    $indicatorFilters = match ($indicator['theme']) {
                        'green' => ['status' => 'available'],
                        'red' => ['status' => 'unavailable'],
                        'yellow' => ['image' => 'without'],
                        default => [],
                    };

                    $indicatorUrl = route(
                        'admin.products.index',
                        array_merge(request()->except(['status', 'image', 'page']), $indicatorFilters),
                    );

                    $indicatorActive = match ($indicator['theme']) {
                        'green' => $status === 'available' && !$image,
                        'red' => $status === 'unavailable' && !$image,
                        'yellow' => $image === 'without' && !$status,
                        default => !$status && !$image,
                    };
                @endphp

                <a href="{{ $indicatorUrl }}"
                    class="catalog-stat catalog-stat-link {{ $indicatorActive ? 'is-active' : '' }}"
                    @if ($indicatorActive) aria-current="true" @endif>

                    <div class="catalog-stat-top">

                        <div class="catalog-stat-icon catalog-theme-{{ $indicator['theme'] }}">

                            <x-icon :name="$indicator['icon']" />

                        </div>

                        <span>
                            {{ $indicator['label'] }}
                        </span>

                    </div>

                    <strong>
                        {{ $indicator['value'] }}
                    </strong>

                    <small>
                        {{ $indicator['description'] }}
                    </small>

                </a>
            @endforeach

        </section>

        {{-- Pesquisa e filtros --}}

        <section class="catalog-panel catalog-filter-panel">

            <div class="catalog-panel-heading">

                <div>

                    <h2>Pesquisar produtos</h2>

                    <p>
                        Encontre rapidamente um item do cardápio.
                    </p>

                </div>

            </div>

            <form method="GET" action="{{ route('admin.products.index') }}" class="catalog-filters">

                <div class="catalog-filter-field catalog-filter-search">

                    <label for="product-search">
                        Buscar produto
                    </label>

                    <div class="catalog-search-wrap">

                        <x-icon name="search" />

                        <input id="product-search" type="search" name="search" value="{{ $search }}"
                            placeholder="Nome ou descrição..." maxlength="100" class="catalog-input">

                    </div>

                </div>

                <div class="catalog-filter-field">

                    <label for="product-category">
                        Categoria
                    </label>

                    <select id="product-category" name="category" class="catalog-input">

                        <option value="">
                            Todas as categorias
                        </option>

                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($categoryId == $category->id)>

                                {{ $category->name }}

                            </option>
                        @endforeach

                    </select>

                </div>

                <div class="catalog-filter-field">

                    <label for="product-status">
                        Disponibilidade
                    </label>

                    <select id="product-status" name="status" class="catalog-input">

                        <option value="">
                            Todos os status
                        </option>

                        <option value="available" @selected($status === 'available')>

                            Disponíveis

                        </option>

                        <option value="unavailable" @selected($status === 'unavailable')>

                            Indisponíveis

                        </option>

                    </select>

                </div>

                <div class="catalog-filter-field">

                    <label for="product-image">
                        Fotografia
                    </label>

                    <select id="product-image" name="image" class="catalog-input">

                        <option value="">
                            Todas as fotografias
                        </option>

                        <option value="with" @selected($image === 'with')>
                            Com fotografia
                        </option>

                        <option value="without" @selected($image === 'without')>
                            Sem fotografia
                        </option>

                    </select>

                </div>

                <div class="catalog-filter-field">

                    <label for="product-sort">
                        Ordenar por
                    </label>

                    <select id="product-sort" name="sort" class="catalog-input">

                        <option value="name_asc" @selected($sort === 'name_asc')>
                            Nome (A-Z)
                        </option>

                        <option value="name_desc" @selected($sort === 'name_desc')>
                            Nome (Z-A)
                        </option>

                        <option value="price_asc" @selected($sort === 'price_asc')>
                            Menor preço
                        </option>

                        <option value="price_desc" @selected($sort === 'price_desc')>
                            Maior preço
                        </option>

                        <option value="recent" @selected($sort === 'recent')>
                            Mais recentes
                        </option>

                    </select>

                </div>

                <input type="hidden" name="view" value="{{ $view }}">

                <div class="catalog-filter-buttons">

                    <button type="submit" class="catalog-button">

                        Filtrar

                    </button>

                    <a href="{{ route('admin.products.index') }}" class="catalog-action">

                        Limpar

                    </a>

                </div>

            </form>

        </section>

        {{-- Resultados --}}

        <div class="catalog-results-heading">

            <div>

                <h2>Catálogo de produtos</h2>

                <p>

                    {{ $products->total() }}

                    {{ $products->total() === 1 ? 'produto encontrado' : 'produtos encontrados' }}

                </p>

            </div>

            <div class="catalog-view-switch" aria-label="Modo de visualização">

                <a href="{{ route('admin.products.index', array_merge(request()->except(['view', 'page']), ['view' => 'grid'])) }}"
                    class="catalog-view-option {{ $view === 'grid' ? 'is-active' : '' }}"
                    @if ($view === 'grid') aria-current="true" @endif>

                    <x-icon name="dashboard" />

                    <span>Grade</span>

                </a>

                <a href="{{ route('admin.products.index', array_merge(request()->except(['view', 'page']), ['view' => 'list'])) }}"
                    class="catalog-view-option {{ $view === 'list' ? 'is-active' : '' }}"
                    @if ($view === 'list') aria-current="true" @endif>

                    <x-icon name="menu" />

                    <span>Lista</span>

                </a>

            </div>
            <span class="catalog-sort-label">

                {{ match ($sort) {
                    'name_desc' => 'Nome (Z-A)',
                    'price_asc' => 'Menor preço',
                    'price_desc' => 'Maior preço',
                    'recent' => 'Mais recentes',
                    default => 'Nome (A-Z)',
                } }}

            </span>

        </div>

        {{-- Estado vazio --}}

        @if ($products->isEmpty())

            <section class="catalog-panel catalog-empty">

                <div class="catalog-empty-icon">

                    <x-icon name="package" />

                </div>

                <h2>Nenhum produto encontrado</h2>

                <p>
                    Cadastre um novo produto ou altere os filtros selecionados.
                </p>

                <div class="catalog-empty-actions">

                    <a href="{{ route('admin.products.create') }}" class="catalog-button">

                        <x-icon name="plus" />

                        Cadastrar produto

                    </a>

                    <a href="{{ route('admin.products.index') }}" class="catalog-action">

                        Limpar filtros

                    </a>

                </div>

            </section>
        @else
            {{-- Grade de produtos --}}

            <section class="catalog-product-grid {{ $view === 'list' ? 'catalog-product-grid--list' : '' }}"
                aria-label="Lista de produtos">

                @foreach ($products as $product)
                    <article class="catalog-product-card">

                        {{-- Fotografia --}}

                        <div class="catalog-card-media">

                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                                    decoding="async" width="640" height="400">
                            @else
                                <div class="catalog-image-placeholder">

                                    <x-icon name="utensils" />

                                    <span>
                                        Sem fotografia
                                    </span>

                                </div>
                            @endif

                            <div class="catalog-card-badges">

                                <span class="catalog-status {{ $product->is_available ? 'active' : 'inactive' }}">

                                    <span class="catalog-status-dot"></span>

                                    {{ $product->is_available ? 'Disponível' : 'Indisponível' }}

                                </span>

                            </div>

                        </div>

                        {{-- Informações do produto --}}

                        <div class="catalog-card-content">

                            <div class="catalog-card-category">

                                <x-icon name="categories" />

                                {{ $product->category?->name ?? 'Sem categoria' }}

                            </div>

                            <h3 class="catalog-card-title">

                                {{ $product->name }}

                            </h3>

                            <p class="catalog-card-description">

                                {{ \Illuminate\Support\Str::limit($product->description ?: 'Nenhuma descrição cadastrada.', 110) }}

                            </p>

                            <div class="catalog-card-price">

                                <span>
                                    Preço de venda
                                </span>

                                <strong>

                                    {{ $product->formatted_price }}

                                </strong>

                            </div>

                            @if ($product->category && !$product->category->is_active)
                                <div class="catalog-category-warning">

                                    <x-icon name="info" />

                                    Categoria desativada

                                </div>
                            @endif

                        </div>

                        {{-- Ações administrativas --}}

                        <footer class="catalog-card-footer">

                            <a href="{{ route('admin.products.edit', $product) }}"
                                class="catalog-action catalog-edit-button">

                                <x-icon name="settings" />

                                Editar

                            </a>

                            <form method="POST" action="{{ route('admin.products.toggle', $product) }}">

                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                    class="catalog-action catalog-toggle-button {{ $product->is_available ? 'toggle-disable' : 'toggle-enable' }}"
                                    aria-label="{{ ($product->is_available ? 'Desativar ' : 'Ativar ') . $product->name }}">

                                    <x-icon :name="$product->is_available ? 'close' : 'check'" />

                                    {{ $product->is_available ? 'Desativar' : 'Ativar' }}

                                </button>

                            </form>

                        </footer>

                    </article>
                @endforeach

            </section>

            {{-- Paginação --}}

            <div class="catalog-pagination">

                {{ $products->links() }}

            </div>

        @endif

    </main>

</body>

</html>
