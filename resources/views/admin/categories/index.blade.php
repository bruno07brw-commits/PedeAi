<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">

    <title>Categorias - PedeAí Admin</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body class="admin-catalog antialiased">

    @include('admin.partials.nav')

    <main class="pf-container">

        <header class="pf-heading">

            <a href="{{ route('admin.products.index') }}" class="pf-back">
                <x-icon name="back" />
                Voltar aos produtos
            </a>

            <span class="pf-eyebrow">GERENCIAMENTO DO CARDÁPIO</span>

            <h1>Categorias</h1>

            <p>Organize os produtos exibidos no cardápio.</p>

        </header>

        @if (session('success'))
            <div class="pf-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="pf-errors" role="alert">

                <strong>Confira as informações:</strong>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>
        @endif

        <div class="pf-layout">

            <section class="pf-panel">

                <div class="pf-panel-heading">

                    <h2>Categorias cadastradas</h2>

                    <p>{{ $categories->count() }} categorias no estabelecimento.</p>

                </div>

                <div class="pf-category-list">

                    @forelse ($categories as $category)
                        <article class="pf-category-card">

                            <h3>{{ $category->name }}</h3>

                            <p class="pf-category-meta">

                                {{ $category->products_count }} produto(s)

                                ·

                                {{ $category->is_active ? 'Ativa' : 'Desativada' }}

                            </p>

                            <form method="POST" action="{{ route('admin.categories.update', $category) }}">

                                @csrf
                                @method('PUT')

                                <div class="pf-field">

                                    <label for="category-name-{{ $category->id }}">
                                        Nome
                                    </label>

                                    <input id="category-name-{{ $category->id }}" name="name"
                                        value="{{ $category->name }}" maxlength="100" required>

                                </div>

                                <div class="pf-field">

                                    <label for="category-order-{{ $category->id }}">
                                        Ordem de exibição
                                    </label>

                                    <input id="category-order-{{ $category->id }}" type="number" name="sort_order"
                                        min="0" max="9999" value="{{ $category->sort_order }}" required>

                                </div>

                                <input type="hidden" name="is_active" value="0">

                                <label class="pf-switch">

                                    <input type="checkbox" name="is_active" value="1" @checked($category->is_active)>

                                    <span>Categoria ativa</span>

                                </label>

                                <div class="pf-actions">

                                    <button type="submit" class="pf-button pf-primary">
                                        Salvar alterações
                                    </button>

                                </div>

                            </form>

                        </article>

                    @empty

                        <p>Nenhuma categoria cadastrada.</p>
                    @endforelse

                </div>

            </section>

            <section class="pf-panel">

                <div class="pf-panel-heading">

                    <h2>Nova categoria</h2>

                    <p>Crie uma categoria para organizar seus produtos.</p>

                </div>

                <form method="POST" action="{{ route('admin.categories.store') }}">

                    @csrf

                    <div class="pf-field">

                        <label for="new-category-name">Nome *</label>

                        <input id="new-category-name" name="name" maxlength="100" placeholder="Ex.: Hambúrgueres"
                            required>

                    </div>

                    <div class="pf-field">

                        <label for="new-category-order">
                            Ordem de exibição
                        </label>

                        <input id="new-category-order" type="number" name="sort_order" min="0" max="9999"
                            value="0" required>

                    </div>

                    <input type="hidden" name="is_active" value="0">

                    <label class="pf-switch">

                        <input type="checkbox" name="is_active" value="1" checked>

                        <span>Categoria ativa</span>

                    </label>

                    <div class="pf-actions">

                        <button type="submit" class="pf-button pf-primary">

                            <x-icon name="plus" />

                            Criar categoria

                        </button>

                    </div>

                </form>

            </section>

        </div>

    </main>

</body>

</html>
