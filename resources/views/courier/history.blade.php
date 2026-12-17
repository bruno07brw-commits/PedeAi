@extends('layouts.courier')

@section('title', 'Histórico')

@section('content')
    @php
        $money = fn($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');
    @endphp

    <div class="grid grid-cols-3 gap-3 text-center">
        <div class="rounded-2xl bg-white p-3 shadow-sm">
            <p class="text-2xl font-extrabold text-orange-600">{{ $totals['today'] }}</p>
            <p class="text-xs text-gray-500">Hoje</p>
        </div>
        <div class="rounded-2xl bg-white p-3 shadow-sm">
            <p class="text-2xl font-extrabold text-orange-600">{{ $totals['week'] }}</p>
            <p class="text-xs text-gray-500">Esta semana</p>
        </div>
        <div class="rounded-2xl bg-white p-3 shadow-sm">
            <p class="text-2xl font-extrabold text-orange-600">{{ $totals['total'] }}</p>
            <p class="text-xs text-gray-500">Total</p>
        </div>
    </div>

    <h2 class="mb-3 mt-6 text-sm font-bold uppercase tracking-wide text-gray-500">Entregas concluídas</h2>

    @forelse ($deliveries as $delivery)
        @php
            $minutes =
                $delivery->picked_up_at && $delivery->delivered_at
                    ? abs((int) round($delivery->picked_up_at->diffInMinutes($delivery->delivered_at)))
                    : null;
        @endphp

        <article class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="font-extrabold text-gray-900">Pedido #{{ $delivery->order_id }}</h3>
                    <p class="text-sm text-gray-600">📍 {{ $delivery->order?->neighborhood }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-bold text-gray-900">{{ $delivery->delivered_at?->format('d/m/Y') }}</p>
                    <p class="text-xs text-gray-500">às {{ $delivery->delivered_at?->format('H:i') }}</p>
                </div>
            </div>

            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
                <span>Retirada: {{ $delivery->picked_up_at?->format('H:i') ?? '—' }}</span>
                @if ($minutes !== null)
                    <span>Tempo em rota: {{ $minutes }} min</span>
                @endif
                @if ($delivery->order)
                    <span>Valor do pedido: {{ $money($delivery->order->total) }}</span>
                @endif
            </div>
        </article>
    @empty
        <p class="rounded-2xl bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
            Você ainda não concluiu nenhuma entrega.
        </p>
    @endforelse

    <div class="mt-4">
        {{ $deliveries->links() }}
    </div>
@endsection
