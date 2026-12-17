@extends('layouts.courier')

@section('title', 'Entregas')

@section('content')
    @php
        $money = fn($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');

        $payments = [
            'cash' => '💵 Dinheiro',
            'card' => '💳 Cartão',
            'pix' => '📲 Pix',
        ];

        $fmtPhone = function (string $d) {
            if (strlen($d) === 11) {
                return sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7));
            }
            if (strlen($d) === 10) {
                return sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6));
            }
            return $d;
        };

        $maxActive = \App\Models\Delivery::MAX_ACTIVE_PER_COURIER;
        $canAccept = $courier->is_available && $current->count() < $maxActive;
        $firstName = \Illuminate\Support\Str::of($courier->user->name)->before(' ')->toString();
    @endphp

    {{-- Disponibilidade --}}
    <section class="rounded-2xl bg-white p-4 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-sm text-gray-500">Olá, {{ $firstName }} · {{ $courier->vehicleLabel() }}</p>
                <p class="text-base font-extrabold {{ $courier->is_available ? 'text-green-600' : 'text-gray-500' }}">
                    {{ $courier->is_available ? '● Disponível' : '○ Indisponível' }}
                </p>
            </div>

            <form method="POST" action="{{ route('courier.availability') }}">
                @csrf
                <button type="submit"
                    class="rounded-xl px-4 py-2.5 text-sm font-bold text-white transition active:scale-95 {{ $courier->is_available ? 'bg-gray-500 hover:bg-gray-600' : 'bg-green-600 hover:bg-green-700' }}">
                    {{ $courier->is_available ? 'Ficar indisponível' : 'Ficar disponível' }}
                </button>
            </form>
        </div>
    </section>

    {{-- Números --}}
    <div class="mt-3 grid grid-cols-3 gap-3 text-center">
        <div class="rounded-2xl bg-white p-3 shadow-sm">
            <p class="text-2xl font-extrabold text-orange-600">{{ $stats['today'] }}</p>
            <p class="text-xs text-gray-500">Hoje</p>
        </div>
        <div class="rounded-2xl bg-white p-3 shadow-sm">
            <p class="text-2xl font-extrabold text-orange-600">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-500">Concluídas</p>
        </div>
        <div class="rounded-2xl bg-white p-3 shadow-sm">
            <p class="text-2xl font-extrabold text-orange-600">{{ $stats['active'] }}</p>
            <p class="text-xs text-gray-500">Em andamento</p>
        </div>
    </div>

    {{-- Minhas entregas (dados completos, só do próprio entregador) --}}
    <h2 class="mb-3 mt-6 text-sm font-bold uppercase tracking-wide text-gray-500">Minhas entregas</h2>

    @forelse ($current as $delivery)
        @php $order = $delivery->order; @endphp

        <article
            class="mb-4 rounded-2xl border-l-4 bg-white p-4 shadow-sm {{ $delivery->status === \App\Enums\DeliveryStatus::PickedUp ? 'border-purple-500' : 'border-blue-500' }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-extrabold text-gray-900">Pedido #{{ $order->id }}</h3>
                    <p class="text-xs text-gray-500">Aceita às {{ $delivery->accepted_at?->format('H:i') }}</p>
                </div>
                <x-delivery-badge :status="$delivery->status" />
            </div>

            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 font-semibold text-gray-500">Cliente</dt>
                    <dd class="text-gray-900">{{ $order->customer_name }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 font-semibold text-gray-500">Contato</dt>
                    <dd class="flex flex-wrap gap-x-3">
                        <a href="tel:+55{{ $order->customer_phone }}"
                            class="font-semibold text-blue-700">{{ $fmtPhone($order->customer_phone) }}</a>
                        <a href="https://wa.me/55{{ $order->customer_phone }}" target="_blank" rel="noopener"
                            class="font-semibold text-green-700">WhatsApp</a>
                    </dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 font-semibold text-gray-500">Endereço</dt>
                    <dd class="text-gray-900">
                        {{ $order->customer_address }}
                        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($order->customer_address) }}"
                            target="_blank" rel="noopener" class="mt-1 block font-semibold text-blue-700">📍 Abrir no
                            mapa</a>
                    </dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 font-semibold text-gray-500">Pagamento</dt>
                    <dd class="text-gray-900">
                        @php $pay = $order->payment; @endphp

                        @if ($pay && $pay->status === \App\Enums\PaymentStatus::Approved)
                            <span class="font-bold text-green-700">✅ Já pago ({{ $pay->method->label() }}). Não
                                cobrar.</span>
                        @elseif ($pay && $pay->method === \App\Enums\PaymentMethod::Cash)
                            💵 Cobrar em dinheiro: <strong>{{ $money($order->total) }}</strong>
                            @if ($pay->needs_change && $pay->change_for !== null)
                                <br>Cliente paga com {{ $money($pay->change_for) }} · levar troco de
                                <strong>{{ $money($pay->changeToBring()) }}</strong>
                            @endif
                        @elseif ($pay)
                            {{ $pay->method->label() }}: {{ mb_strtolower($pay->status->label()) }}. Confirme com o
                            restaurante antes de entregar.
                        @else
                            {{ $payments[$order->payment_method] ?? $order->payment_method }}
                        @endif
                    </dd>
                </div>
                @if ($order->notes)
                    <div class="flex gap-2">
                        <dt class="w-20 shrink-0 font-semibold text-gray-500">Obs.</dt>
                        <dd class="text-gray-900">{{ $order->notes }}</dd>
                    </div>
                @endif
            </dl>

            <ul class="mt-3 space-y-1 rounded-xl bg-gray-50 p-3 text-sm">
                @foreach ($order->items as $item)
                    <li class="text-gray-700">{{ $item->quantity }}x {{ $item->product_name }}</li>
                @endforeach
            </ul>

            @if ($delivery->status === \App\Enums\DeliveryStatus::Accepted)
                <form method="POST" action="{{ route('courier.deliveries.pickup', $delivery) }}" class="mt-4">
                    @csrf
                    <button type="submit"
                        class="w-full rounded-xl bg-purple-600 py-3.5 text-base font-bold text-white transition hover:bg-purple-700 active:scale-[0.98]">
                        Retirei o pedido · iniciar entrega
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('courier.deliveries.complete', $delivery) }}" class="mt-4"
                    onsubmit="return confirm('Confirmar que o pedido foi entregue?')">
                    @csrf
                    <button type="submit"
                        class="w-full rounded-xl bg-green-600 py-3.5 text-base font-bold text-white transition hover:bg-green-700 active:scale-[0.98]">
                        Marcar como entregue
                    </button>
                </form>
            @endif
        </article>
    @empty
        <p class="rounded-2xl bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
            Você não tem entregas em andamento.
        </p>
    @endforelse

    {{-- Entregas disponíveis (sem dados pessoais do cliente) --}}
    <h2 class="mb-3 mt-6 text-sm font-bold uppercase tracking-wide text-gray-500">
        Disponíveis para entrega ({{ $available->count() }})
    </h2>

    @if (!$canAccept)
        <p class="mb-3 rounded-xl bg-yellow-50 px-4 py-3 text-sm font-medium text-yellow-800">
            @if (!$courier->is_available)
                Fique disponível para poder aceitar entregas.
            @else
                Você já tem {{ $maxActive }} entregas em andamento. Conclua uma para aceitar outra.
            @endif
        </p>
    @endif

    @forelse ($available as $delivery)
        @php $order = $delivery->order; @endphp

        <article class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-extrabold text-gray-900">Pedido #{{ $order->id }}</h3>
                    <p class="text-sm text-gray-600">📍 {{ $order->neighborhood }}</p>
                </div>
                <div class="text-right">
                    <p class="text-lg font-extrabold text-orange-600">{{ $money($order->total) }}</p>
                    <p class="text-xs text-gray-500">{{ $order->items->sum('quantity') }} item(ns)</p>
                </div>
            </div>

            <p class="mt-1 text-xs text-gray-500">Disponível desde {{ $delivery->available_at?->format('H:i') }}</p>

            @if ($canAccept)
                <form method="POST" action="{{ route('courier.deliveries.accept', $delivery) }}" class="mt-3">
                    @csrf
                    <button type="submit"
                        class="w-full rounded-xl bg-orange-600 py-3.5 text-base font-bold text-white transition hover:bg-orange-700 active:scale-[0.98]">
                        Aceitar entrega
                    </button>
                </form>
            @else
                <button type="button" disabled
                    class="mt-3 w-full cursor-not-allowed rounded-xl bg-gray-200 py-3.5 text-base font-bold text-gray-400">
                    Aceitar entrega
                </button>
            @endif
        </article>
    @empty
        <p class="rounded-2xl bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
            Nenhuma entrega disponível agora. A lista atualiza sozinha.
        </p>
    @endforelse
@endsection

@push('scripts')
    <script>
        // Atualiza a lista a cada 20 segundos, sem atrapalhar quem está usando a tela
        setInterval(function() {
            if (!document.hidden) {
                window.location.reload();
            }
        }, 20000);
    </script>
@endpush
