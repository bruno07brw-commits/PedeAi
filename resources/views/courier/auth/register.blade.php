@extends('layouts.courier')

@section('title', 'Cadastro')

@section('content')
    @php
        $input =
            'w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-3 text-base placeholder-gray-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-200';
    @endphp

    <div class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold text-gray-900">Seja um entregador</h1>
        <p class="mt-1 text-sm text-gray-500">Depois do cadastro, o restaurante precisa aprovar seu acesso.</p>

        <form method="POST" action="{{ route('courier.register.submit') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-sm font-semibold text-gray-700">Nome completo</label>
                <input id="name" name="name" type="text" required maxlength="80" autocomplete="name"
                    value="{{ old('name') }}" class="{{ $input }}">
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-semibold text-gray-700">E-mail</label>
                <input id="email" name="email" type="email" required maxlength="120" autocomplete="email"
                    value="{{ old('email') }}" class="{{ $input }}">
            </div>

            <div>
                <label for="phone" class="mb-1 block text-sm font-semibold text-gray-700">Telefone / WhatsApp</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" required maxlength="20"
                    placeholder="(88) 99999-9999" value="{{ old('phone') }}" class="{{ $input }}">
            </div>

            <div>
                <label for="vehicle_type" class="mb-1 block text-sm font-semibold text-gray-700">Tipo de veículo</label>
                <select id="vehicle_type" name="vehicle_type" required class="{{ $input }}">
                    <option value="">Selecione...</option>
                    @foreach (\App\Models\DeliveryPerson::VEHICLES as $value => $label)
                        <option value="{{ $value }}" @selected(old('vehicle_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-semibold text-gray-700">Senha (mínimo 8
                    caracteres)</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                    class="{{ $input }}">
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-semibold text-gray-700">Repita a
                    senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                    autocomplete="new-password" class="{{ $input }}">
            </div>

            <button type="submit"
                class="w-full rounded-xl bg-orange-600 py-3.5 text-base font-bold text-white transition hover:bg-orange-700 active:scale-[0.98]">
                Enviar cadastro
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-gray-600">
            Já tem conta?
            <a href="{{ route('courier.login') }}" class="font-bold text-orange-600 hover:underline">Entrar</a>
        </p>
    </div>
@endsection
