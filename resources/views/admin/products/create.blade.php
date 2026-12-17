<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">

    <title>Novo produto - PedeAí Admin</title>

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

            <h1>Novo produto</h1>

            <p>Adicione um novo produto ao cardápio do estabelecimento.</p>

        </header>

        @include('admin.products.form')

    </main>

</body>

</html>
