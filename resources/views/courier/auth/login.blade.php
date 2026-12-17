@extends('layouts.courier')

@section('title', 'Entrar')

@section('content')
    @php
        $input =
            'w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-base placeholder-gray-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-200';
    @endphp

    <div class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold text-gray-900">Entrar</h1>
        <p class="mt-1 text-sm text-gray-500">Acesse o painel de entregas.</p>

        <form method="POST" action="{{ route('courier.login.submit') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1 block text-sm font-semibold text-gray-700">E-mail</label>
                <input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}"
                    class="{{ $input }}">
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

        <p class="mt-5 text-center text-sm text-gray-600">
            Ainda não tem conta?
            <a href="{{ route('courier.register') }}" class="font-bold text-orange-600 hover:underline">Cadastre-se</a>
        </p>
    </div>
@endsection
