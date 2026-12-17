<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Entregas - PedeAí Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-100 text-gray-800 antialiased">

    @include('admin.partials.nav')

    <main class="mx-auto max-w-6xl space-y-8 px-4 py-6">

        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Entregas em andamento --}}
        <section>
            <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-gray-500">
                Entregas em andamento ({{ $active->count() }})
            </h2>

            @if ($active->isEmpty())
                <p class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 shadow-sm">
                    Nenhuma entrega em andamento. Disponibilize um pedido "Em preparo" na tela de pedidos.
                </p>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($active as $delivery)
                        <article class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-extrabold text-gray-900">Pedido #{{ $delivery->order_id }}</h3>
                                    <p class="text-sm text-gray-600">📍 {{ $delivery->order?->neighborhood }}</p>
                                </div>
                                <x-delivery-badge :status="$delivery->status" />
                            </div>

                            <p class="mt-2 text-sm text-gray-700">
                                @if ($delivery->courier)
                                    Entregador: <strong>{{ $delivery->courier->user->name }}</strong>
                                    · {{ $delivery->courier->vehicleLabel() }}
                                @else
                                    Aguardando um entregador aceitar.
                                @endif
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                                Disponibilizada {{ $delivery->available_at?->format('H:i') ?? '—' }}
                                @if ($delivery->accepted_at)
                                    · aceita {{ $delivery->accepted_at->format('H:i') }}
                                @endif
                                @if ($delivery->picked_up_at)
                                    · retirada {{ $delivery->picked_up_at->format('H:i') }}
                                @endif
                            </p>

                            <a href="{{ route('admin.orders.show', $delivery->order_id) }}"
                                class="mt-3 inline-block text-sm font-semibold text-orange-600 hover:underline">
                                Ver pedido &rarr;
                            </a>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Entregadores --}}
        <section>
            <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-gray-500">
                Entregadores ({{ $couriers->count() }})
            </h2>

            @if ($couriers->isEmpty())
                <p class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 shadow-sm">
                    Nenhum entregador cadastrado. O cadastro é feito em
                    <strong>{{ route('courier.register') }}</strong>.
                </p>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($couriers as $courier)
                        <article class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-extrabold text-gray-900">{{ $courier->user->name }}</h3>
                                    <p class="text-xs text-gray-500">{{ $courier->user->email }}</p>
                                </div>

                                @if ($courier->is_approved)
                                    <span
                                        class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-800">Aprovado</span>
                                @else
                                    <span
                                        class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-bold text-yellow-800">Pendente
                                        / bloqueado</span>
                                @endif
                            </div>

                            <dl class="mt-3 space-y-1 text-sm">
                                <div class="flex gap-2">
                                    <dt class="w-24 shrink-0 font-semibold text-gray-500">Telefone</dt>
                                    <dd>
                                        <a href="https://wa.me/55{{ $courier->phone }}" target="_blank" rel="noopener"
                                            class="font-medium text-green-700 hover:underline">{{ $courier->formatted_phone }}</a>
                                    </dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="w-24 shrink-0 font-semibold text-gray-500">Veículo</dt>
                                    <dd class="text-gray-900">{{ $courier->vehicleLabel() }}</dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="w-24 shrink-0 font-semibold text-gray-500">Status</dt>
                                    <dd class="text-gray-900">
                                        {{ $courier->is_available ? '● Disponível' : '○ Indisponível' }}</dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="w-24 shrink-0 font-semibold text-gray-500">Concluídas</dt>
                                    <dd class="text-gray-900">{{ $courier->delivered_count }}</dd>
                                </div>
                            </dl>

                            <div class="mt-3">
                                @if ($courier->is_approved)
                                    <form method="POST" action="{{ route('admin.couriers.block', $courier) }}"
                                        onsubmit="return confirm('Bloquear este entregador?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="rounded-xl border border-red-200 px-4 py-2 text-sm font-bold text-red-700 transition hover:bg-red-50">
                                            Bloquear
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.couriers.approve', $courier) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="rounded-xl bg-green-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-green-700 active:scale-95">
                                            Aprovar entregador
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </main>

    <script>
        // Atualiza a tela a cada 30 segundos
        setInterval(function() {
            if (!document.hidden) {
                window.location.reload();
            }
        }, 30000);
    </script>
</body>

</html>
