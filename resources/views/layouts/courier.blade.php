<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Entregador') - PedeAí</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .is-hidden {
            display: none !important;
        }
    </style>
</head>

<body class="min-h-screen bg-gray-100 text-gray-800 antialiased">

    <header class="sticky top-0 z-30 border-b border-gray-200 bg-white">
        <div class="mx-auto flex max-w-xl items-center justify-between px-4 py-3">
            <span class="text-xl font-extrabold tracking-tight text-orange-600">
                Pede<span class="text-gray-900">Aí</span>
                <span class="ml-1 text-sm font-semibold text-gray-500">Entregas</span>
            </span>

            @isset($courier)
                <form method="POST" action="{{ route('courier.logout') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-full px-3 py-1.5 text-sm font-semibold text-gray-500 transition hover:bg-gray-100 hover:text-red-600">
                        Sair
                    </button>
                </form>
            @endisset
        </div>
    </header>

    <main class="mx-auto max-w-xl px-4 pb-28 pt-4">

        @if (session('success'))
            <div
                class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        @yield('content')
    </main>

    @isset($courier)
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)]">
            <div class="mx-auto grid max-w-xl grid-cols-2">
                <a href="{{ route('courier.dashboard') }}"
                    class="py-3 text-center text-sm font-bold transition {{ request()->routeIs('courier.dashboard') ? 'text-orange-600' : 'text-gray-500' }}">
                    🛵 Entregas
                </a>
                <a href="{{ route('courier.history') }}"
                    class="py-3 text-center text-sm font-bold transition {{ request()->routeIs('courier.history') ? 'text-orange-600' : 'text-gray-500' }}">
                    📋 Histórico
                </a>
            </div>
        </nav>
    @endisset

    @stack('scripts')
</body>

</html>
