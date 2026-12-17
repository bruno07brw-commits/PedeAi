<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Entrar - PedeAí Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .hero-bg {
            background: linear-gradient(135deg, #f97316 0%, #ef4444 100%);
        }
    </style>
</head>

<body class="min-h-screen bg-gray-100 text-gray-800 antialiased">

    <div class="hero-bg px-4 pb-24 pt-12 text-center text-white">
        <p class="text-3xl font-extrabold tracking-tight">PedeAí</p>
        <p class="mt-1 text-sm text-orange-50">Painel do restaurante</p>
    </div>

    <main class="-mt-16 px-4 pb-10">
        <div class="mx-auto max-w-md rounded-2xl bg-white p-6 shadow-lg">
            <h1 class="text-2xl font-extrabold text-gray-900">Entrar</h1>
            <p class="mt-1 text-sm text-gray-500">Acesse com o e-mail e a senha do administrador.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            @php
                $input =
                    'w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-base placeholder-gray-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-200';
            @endphp

            <form method="POST" action="{{ route('admin.login.submit') }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="email" class="mb-1 block text-sm font-semibold text-gray-700">E-mail</label>
                    <input id="email" name="email" type="email" required autofocus autocomplete="email"
                        value="{{ old('email') }}" class="{{ $input }}">
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-semibold text-gray-700">Senha</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        class="{{ $input }}">
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="remember" value="1"
                        class="h-4 w-4 rounded border-gray-300 text-orange-600">
                    Manter conectado
                </label>

                <button type="submit"
                    class="w-full rounded-xl bg-orange-600 py-3.5 text-base font-bold text-white transition hover:bg-orange-700 active:scale-[0.98]">
                    Entrar
                </button>
            </form>

            <p class="mt-5 text-center text-sm text-gray-500">
                <a href="{{ route('home') }}" class="font-semibold text-orange-600 hover:underline">&larr; Voltar ao
                    cardápio</a>
            </p>
        </div>
    </main>
</body>

</html>
