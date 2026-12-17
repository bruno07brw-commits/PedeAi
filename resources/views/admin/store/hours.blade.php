@php
    $input =
        'rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-200';
    $card = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm';
@endphp
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Horários - PedeAí Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-100 text-gray-800 antialiased">

    @include('admin.partials.nav')

    <main class="mx-auto max-w-4xl space-y-6 px-4 py-6">

        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h1 class="text-2xl font-extrabold text-gray-900">Horários e abertura da loja</h1>

        {{-- Situação e controles --}}
        <section class="{{ $card }} space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <span
                    class="rounded-full px-4 py-1.5 text-sm font-bold {{ $status['is_open'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                    ● {{ $status['is_open'] ? 'Loja aberta' : 'Loja fechada' }}
                </span>
                <p class="text-sm text-gray-600">
                    @if ($status['message'])
                        {{ $status['message'] }}
                    @endif
                    @if ($status['next_open'])
                        Abre {{ $status['next_open'] }}.
                    @endif
                    @if ($status['is_open'] && $status['closes_at'])
                        Fecha às {{ $status['closes_at'] }}.
                    @endif
                </p>
            </div>

            <p class="text-xs text-gray-500">
                Modo atual:
                <strong>
                    @switch($status['mode'])
                        @case('manual_open')
                            aberta manualmente (ignora os horários)
                        @break

                        @case('manual_closed')
                            fechada até você reabrir
                        @break

                        @case('temporary_closed')
                            fechamento temporário
                        @break

                        @default
                            automático (segue os horários abaixo)
                    @endswitch
                </strong>
            </p>

            <div class="grid gap-4 md:grid-cols-2">
                {{-- Modo manual --}}
                <form method="POST" action="{{ route('admin.store.mode') }}"
                    class="space-y-2 rounded-xl border border-gray-200 p-4">
                    @csrf
                    @method('PATCH')
                    <p class="text-sm font-bold text-gray-800">Controle manual</p>
                    <label for="closed_message" class="block text-xs font-semibold text-gray-600">Mensagem para o
                        cliente (motivo do fechamento)</label>
                    <input id="closed_message" name="closed_message" type="text" maxlength="200"
                        value="{{ old('closed_message', $settings->closed_message) }}"
                        placeholder="Ex.: Voltamos às 19h. Obrigado pela compreensão!"
                        class="{{ $input }} w-full">
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="submit" name="mode" value="auto"
                            class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50">Automático</button>
                        <button type="submit" name="mode" value="open"
                            class="rounded-lg bg-green-600 px-3 py-2 text-xs font-bold text-white hover:bg-green-700">Abrir
                            agora</button>
                        <button type="submit" name="mode" value="closed"
                            class="rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white hover:bg-red-700">Fechar
                            até eu reabrir</button>
                    </div>
                </form>

                {{-- Fechamento temporário --}}
                <form method="POST" action="{{ route('admin.store.mode') }}"
                    class="space-y-2 rounded-xl border border-gray-200 p-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="mode" value="auto">
                    <p class="text-sm font-bold text-gray-800">Fechamento temporário</p>
                    <p class="text-xs text-gray-500">A loja reabre sozinha no horário combinado.</p>
                    <div class="flex flex-wrap gap-2">
                        <select name="closed_minutes" class="{{ $input }}">
                            <option value="30">30 minutos</option>
                            <option value="60">1 hora</option>
                            <option value="120">2 horas</option>
                            <option value="240">4 horas</option>
                        </select>
                        <input name="closed_message" type="text" maxlength="200" placeholder="Motivo (opcional)"
                            class="{{ $input }} flex-1">
                    </div>
                    <button type="submit"
                        class="rounded-lg bg-orange-600 px-3 py-2 text-xs font-bold text-white hover:bg-orange-700">Fechar
                        temporariamente</button>
                </form>
            </div>
        </section>

        {{-- Horário semanal --}}
        <section class="{{ $card }}">
            <h2 class="text-sm font-bold uppercase tracking-wide text-gray-500">Horário semanal</h2>
            <p class="mt-1 text-xs text-gray-500">
                Abertura e fechamento iguais (ex.: 00:00 e 00:00) = aberto 24 horas.
                Fechamento menor que a abertura (ex.: 18:00 e 02:00) = fecha depois da meia-noite.
            </p>

            <form method="POST" action="{{ route('admin.store.hours.update') }}" class="mt-3">
                @csrf
                @method('PUT')

                @foreach ($weekly as $day)
                    @php $d = $day['weekday']; @endphp
                    <div
                        class="flex flex-wrap items-center gap-3 border-b border-gray-100 py-3 {{ $day['is_today'] ? 'bg-orange-50/50' : '' }}">
                        <span class="w-36 text-sm font-semibold text-gray-800">
                            {{ $day['label'] }}@if ($day['is_today'])
                                <span class="text-xs font-bold text-orange-600">(hoje)</span>
                            @endif
                        </span>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="hidden" name="hours[{{ $d }}][is_open]" value="0">
                            <input type="checkbox" name="hours[{{ $d }}][is_open]" value="1"
                                @checked(old("hours.{$d}.is_open", $day['is_open'])) class="h-4 w-4 rounded border-gray-300 text-orange-600">
                            Aberto
                        </label>

                        <input type="time" name="hours[{{ $d }}][opens_at]"
                            value="{{ old("hours.{$d}.opens_at", $day['opens_at']) }}" class="{{ $input }}"
                            aria-label="Abertura de {{ $day['label'] }}">
                        <span class="text-sm text-gray-500">às</span>
                        <input type="time" name="hours[{{ $d }}][closes_at]"
                            value="{{ old("hours.{$d}.closes_at", $day['closes_at']) }}" class="{{ $input }}"
                            aria-label="Fechamento de {{ $day['label'] }}">
                    </div>
                @endforeach

                <div class="mt-4 flex justify-end">
                    <button type="submit"
                        class="rounded-xl bg-orange-600 px-6 py-2.5 text-sm font-bold text-white transition hover:bg-orange-700 active:scale-95">
                        Salvar horários
                    </button>
                </div>
            </form>
        </section>

        {{-- Datas especiais --}}
        <section class="{{ $card }}">
            <h2 class="text-sm font-bold uppercase tracking-wide text-gray-500">Feriados e datas especiais</h2>
            <p class="mt-1 text-xs text-gray-500">Uma data especial vence o horário semanal naquele dia.</p>

            <form method="POST" action="{{ route('admin.store.special.store') }}"
                class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="sp-date" class="mb-1 block text-xs font-semibold text-gray-600">Data</label>
                    <input id="sp-date" type="date" name="date" required value="{{ old('date') }}"
                        class="{{ $input }}">
                </div>
                <div>
                    <label for="sp-name" class="mb-1 block text-xs font-semibold text-gray-600">Nome</label>
                    <input id="sp-name" type="text" name="name" required maxlength="80"
                        value="{{ old('name') }}" placeholder="Ex.: Natal" class="{{ $input }}">
                </div>
                <div>
                    <label for="sp-open" class="mb-1 block text-xs font-semibold text-gray-600">Neste dia</label>
                    <select id="sp-open" name="is_open" class="{{ $input }}">
                        <option value="0" @selected(old('is_open') === '0')>Fechado o dia todo</option>
                        <option value="1" @selected(old('is_open') === '1')>Horário especial</option>
                    </select>
                </div>
                <div>
                    <label for="sp-opens" class="mb-1 block text-xs font-semibold text-gray-600">Abre</label>
                    <input id="sp-opens" type="time" name="opens_at" value="{{ old('opens_at') }}"
                        class="{{ $input }}">
                </div>
                <div>
                    <label for="sp-closes" class="mb-1 block text-xs font-semibold text-gray-600">Fecha</label>
                    <input id="sp-closes" type="time" name="closes_at" value="{{ old('closes_at') }}"
                        class="{{ $input }}">
                </div>
                <button type="submit"
                    class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-gray-700">Adicionar</button>
            </form>

            @if (count($specials) === 0)
                <p class="mt-4 rounded-xl bg-gray-50 px-4 py-6 text-center text-sm text-gray-500">Nenhuma data especial
                    cadastrada.</p>
            @else
                <ul class="mt-4 divide-y divide-gray-100">
                    @foreach ($specials as $special)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <div>
                                <p class="font-semibold text-gray-900">{{ $special['name'] }}</p>
                                <p class="text-xs text-gray-500">{{ $special['date'] }} · {{ $special['weekday'] }} ·
                                    {{ $special['hours'] }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.store.special.destroy', $special['id']) }}"
                                onsubmit="return confirm('Remover esta data especial?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="text-xs font-bold text-red-600 hover:underline">Remover</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </main>
</body>

</html>
