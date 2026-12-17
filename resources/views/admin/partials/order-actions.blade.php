@php
    $cancelled = \App\Enums\OrderStatus::Cancelled;
    $pm = fn($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');

    $payment = $order->payment;
    $paymentTheme = match ($payment?->status->value) {
        'approved' => 'payment-theme-approved',
        'pending' => 'payment-theme-pending',
        'refunded' => 'payment-theme-refunded',
        'cancelled', 'declined' => 'payment-theme-error',
        default => 'payment-theme-neutral',
    };
    $delivery = $order->delivery;
    $deliveryActive = $delivery && $delivery->isActive();
    $awaitingPayment = $payment && $payment->isPrepaid() && $payment->status !== \App\Enums\PaymentStatus::Approved;

    $forward = array_filter($order->status->allowedTransitions(), function ($next) use (
        $cancelled,
        $deliveryActive,
        $awaitingPayment,
    ) {
        if ($next === $cancelled) {
            return false;
        }

        if (
            $deliveryActive &&
            in_array($next, [\App\Enums\OrderStatus::OutForDelivery, \App\Enums\OrderStatus::Delivered], true)
        ) {
            return false;
        }

        if ($next === \App\Enums\OrderStatus::Preparing && $awaitingPayment) {
            return false;
        }

        return true;
    });

    $canCancel = $order->status->canTransitionTo($cancelled);
    $canPublish = $order->status === \App\Enums\OrderStatus::Preparing && !$delivery;

    $buttonStyles = [
        'preparing' => 'bg-green-600 hover:bg-green-700',
        'out_for_delivery' => 'bg-purple-600 hover:bg-purple-700',
        'delivered' => 'bg-green-600 hover:bg-green-700',
    ];
@endphp

{{-- Pagamento --}}
@if ($payment)
    <div class="order-payment-panel {{ $paymentTheme }} mb-3 space-y-1 rounded-xl border p-3 text-sm">
        <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2 font-semibold text-emerald-900">

                <x-icon :name="match ($payment->method->value) {
                    'pix' => 'pix',
                    'cash' => 'cash',
                    default => 'card',
                }" class="h-5 w-5" />

                {{ $payment->method->label() }}

            </span>
            <x-payment-badge :status="$payment->status" />
        </div>

        <p class="text-xs text-emerald-800">
            {{ $payment->isPrepaid() ? 'Pagamento antecipado (online)' : 'Pagamento na entrega' }}
            · {{ $pm($payment->amount) }}
            @if ($order->coupon_code)
                · cupom {{ $order->coupon_code }} (−{{ $pm($order->discount_amount) }})
            @endif
        </p>

        @if ($payment->card_last4)
            <p class="text-xs text-emerald-800">{{ $payment->card_brand }} final {{ $payment->card_last4 }}</p>
        @endif

        @if ($payment->needs_change && $payment->change_for !== null)
            <p class="text-xs text-emerald-800">
                Cliente paga com {{ $pm($payment->change_for) }} · levar troco de
                <strong>{{ $pm($payment->changeToBring()) }}</strong>
            </p>
        @endif

        @if ($payment->failure_reason)
            <p class="text-xs font-medium text-red-700">{{ $payment->failure_reason }}</p>
        @endif

        <p class="text-xs text-emerald-700">
            @if ($payment->paid_at)
                Pago em {{ $payment->paid_at->format('d/m H:i') }}
            @endif
            @if ($payment->refunded_at)
                · reembolsado em {{ $payment->refunded_at->format('d/m H:i') }}
            @endif
        </p>

        @if ($awaitingPayment && $order->status === \App\Enums\OrderStatus::Pending)
            <p class="text-xs font-semibold text-yellow-800">Aguarde a confirmação do pagamento para aceitar o pedido.
            </p>
        @endif

        @if ($payment->status === \App\Enums\PaymentStatus::Pending)
            <form method="POST" action="{{ route('admin.payments.confirm', $order) }}" class="pt-1">
                @csrf
                @method('PATCH')
                <button type="submit"
                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                    Confirmar pagamento recebido
                </button>
            </form>
        @elseif ($payment->status === \App\Enums\PaymentStatus::Approved)
            <form method="POST" action="{{ route('admin.payments.refund', $order) }}" class="pt-1"
                onsubmit="return confirm('Reembolsar este pagamento?')">
                @csrf
                @method('PATCH')
                <button type="submit" class="text-xs font-bold text-red-600 hover:underline">Reembolsar
                    pagamento</button>
            </form>
        @endif
    </div>
@endif

{{-- Dados da entrega --}}
@if ($delivery)
    <div class="mb-3 space-y-1 rounded-xl border border-indigo-100 bg-indigo-50 p-3 text-sm">
        <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2 font-semibold text-indigo-900">

                <x-icon name="bike" class="h-5 w-5" />

                Entrega

            </span>
            <x-delivery-badge :status="$delivery->status" />
        </div>

        @if ($delivery->courier)
            <p class="text-indigo-900">
                <strong>{{ $delivery->courier->user->name }}</strong> · {{ $delivery->courier->vehicleLabel() }}
            </p>
            <p>
                <a href="https://wa.me/55{{ $delivery->courier->phone }}" target="_blank" rel="noopener"
                    class="font-medium text-green-700 hover:underline">{{ $delivery->courier->formatted_phone }}</a>
            </p>
        @else
            <p class="text-indigo-800">Aguardando um entregador aceitar.</p>
        @endif

        <p class="text-xs text-indigo-700">
            Disponibilizada {{ $delivery->available_at?->format('H:i') ?? '—' }}
            @if ($delivery->accepted_at)
                · aceita {{ $delivery->accepted_at->format('H:i') }}
            @endif
            @if ($delivery->picked_up_at)
                · retirada {{ $delivery->picked_up_at->format('H:i') }}
            @endif
            @if ($delivery->delivered_at)
                · entregue {{ $delivery->delivered_at->format('H:i') }}
            @endif
        </p>

        @if ($delivery->status === \App\Enums\DeliveryStatus::Available)
            <form method="POST" action="{{ route('admin.deliveries.withdraw', $order) }}" class="pt-1">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs font-bold text-red-600 hover:underline">Retirar da lista</button>
            </form>
        @elseif ($delivery->status === \App\Enums\DeliveryStatus::Accepted)
            <form method="POST" action="{{ route('admin.deliveries.release', $order) }}" class="pt-1">
                @csrf
                @method('PATCH')
                <button type="submit" class="text-xs font-bold text-red-600 hover:underline">Liberar entregador (voltar
                    para a lista)</button>
            </form>
        @endif
    </div>
@endif

@if ($order->status->isFinal())
    <p class="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-500">
        Pedido finalizado. Nenhuma ação disponível.
    </p>
@else
    <div class="space-y-3">
        @if ($forward || $canPublish)
            <div class="flex flex-wrap gap-2">
                @foreach ($forward as $next)
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $next->value }}">
                        <button type="submit"
                            class="rounded-xl px-4 py-2 text-sm font-bold text-white transition active:scale-95 {{ $buttonStyles[$next->value] ?? 'bg-gray-700 hover:bg-gray-800' }}">
                            {{ $next->actionLabel() }}
                        </button>
                    </form>
                @endforeach

                @if ($canPublish)
                    <form method="POST" action="{{ route('admin.deliveries.publish', $order) }}">
                        @csrf
                        <button type="submit"
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-indigo-700 active:scale-95">
                            <span class="inline-flex items-center gap-2">

                                <x-icon name="bike" class="h-4 w-4" />

                                Disponibilizar para entrega

                            </span>
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @if ($canCancel)
            <details class="rounded-xl border border-red-200 bg-red-50 px-3 py-2">
                <summary class="cursor-pointer text-sm font-semibold text-red-700">Cancelar pedido</summary>

                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-2 space-y-2">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $cancelled->value }}">
                    <input type="text" name="note" maxlength="200" placeholder="Motivo (o cliente vai ver)"
                        class="w-full rounded-lg border border-red-200 bg-white px-3 py-2 text-sm focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-200">
                    <button type="submit"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-red-700 active:scale-95">
                        Confirmar cancelamento
                    </button>
                </form>
            </details>
        @endif
    </div>
@endif
