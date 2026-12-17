@php
    $money = fn($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pedido #{{ $order->id }} - {{ \App\Models\StoreSetting::current()->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand-style />

    <style>
        .is-hidden {
            display: none !important;
        }

        .hero-bg {
            background: linear-gradient(135deg, var(--color-orange-500, #f97316) 0%, var(--brand-secondary, #ef4444) 100%);
        }

        .pulse-ring {
            animation: pulseRing 1.6s ease-out infinite;
        }

        @keyframes pulseRing {
            0% {
                box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.55);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(249, 115, 22, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(249, 115, 22, 0);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            * {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-gray-50 text-gray-800 antialiased">

    <header class="border-b border-gray-200 bg-white">
        <div class="mx-auto flex max-w-xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="text-2xl font-extrabold tracking-tight text-orange-600">
                {{ \App\Models\StoreSetting::current()->name }}
            </a>
            <a href="{{ route('home') }}" class="text-sm font-semibold text-gray-600 hover:text-orange-600">
                Voltar ao cardápio
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-xl space-y-4 px-4 py-6">

        {{-- Status atual --}}
        <section id="status-card" class="hero-bg rounded-2xl p-6 text-white shadow-lg transition-colors duration-500">
            <p class="text-sm font-semibold text-white/80">Pedido #{{ $order->id }} · {{ $firstName }}</p>
            <div class="mt-3 flex items-center gap-3">
                <span id="status-emoji" class="text-4xl" aria-hidden="true">🕒</span>
                <h1 id="status-label" class="text-2xl font-extrabold">{{ $payload['label'] }}</h1>
            </div>
            <p id="status-message" class="mt-2 text-white/90">{{ $payload['message'] }}</p>
            <p id="delivery-note" class="is-hidden mt-3 rounded-lg bg-white/20 px-3 py-2 text-sm font-medium"></p>
            <p id="cancel-reason" class="is-hidden mt-2 rounded-lg bg-white/20 px-3 py-2 text-sm font-medium"></p>
        </section>

        {{-- Pagamento --}}
        <section id="payment-card" class="is-hidden rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-bold uppercase tracking-wide text-gray-500">Pagamento</h2>
                <span id="pay-badge" class="rounded-full px-3 py-1 text-xs font-bold"></span>
            </div>
            <p id="pay-headline" class="mt-2 text-sm font-medium text-gray-800"></p>
            <p id="pay-detail" class="mt-1 text-xs text-gray-500"></p>

            <div id="pix-box" class="is-hidden mt-3 rounded-xl bg-gray-50 p-3">
                <p class="text-xs font-semibold text-gray-500">Pix copia e cola</p>
                <textarea id="pix-code" readonly rows="3"
                    class="mt-1 w-full resize-none rounded-lg border border-gray-200 bg-white p-2 text-xs text-gray-700"></textarea>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button id="pix-copy" type="button"
                        class="rounded-lg bg-gray-900 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-gray-700">
                        Copiar código
                    </button>
                    <button id="pix-simulate" type="button"
                        class="is-hidden rounded-lg bg-yellow-500 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-yellow-600">
                        Simular pagamento (teste)
                    </button>
                </div>
                <p class="mt-2 text-[11px] text-gray-400">O restaurante começa a preparar o pedido assim que o pagamento
                    for confirmado.</p>
            </div>
        </section>

        {{-- Linha do tempo --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-500">Andamento</h2>
            <ol id="timeline"></ol>

            <div
                class="mt-2 flex items-center justify-between gap-3 border-t border-gray-100 pt-3 text-xs text-gray-500">
                <span id="live-note">Atualizando automaticamente...</span>
                <span>Última verificação: <span id="last-check">agora</span></span>
            </div>
            <p id="offline"
                class="is-hidden mt-2 rounded-lg bg-yellow-50 px-3 py-2 text-xs font-medium text-yellow-800">
                Sem conexão no momento. Tentando de novo...
            </p>
            <noscript>
                <p class="mt-2 text-xs text-gray-500">Ative o JavaScript para acompanhar o andamento em tempo real.</p>
            </noscript>
        </section>

        {{-- Resumo do pedido --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-gray-500">Resumo do pedido</h2>

            <ul class="space-y-1 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3">
                        <span class="text-gray-800">{{ $item->quantity }}x {{ $item->product_name }}</span>
                        <span class="shrink-0 font-medium text-gray-600">{{ $money($item->total) }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-3 space-y-1 border-t border-gray-100 pt-3 text-sm">
                <div class="flex justify-between text-gray-600">
                    <span>Subtotal</span><span>{{ $money($order->subtotal) }}</span>
                </div>
                @if ((float) $order->discount_amount > 0)
                    <div class="flex justify-between font-semibold text-green-700">
                        <span>Desconto{{ $order->coupon_code ? ' (' . $order->coupon_code . ')' : '' }}</span>
                        <span>- {{ $money($order->discount_amount) }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-gray-600">
                    <span>Taxa de entrega</span><span>{{ $money($order->delivery_fee) }}</span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-gray-900">
                    <span>Total</span><span class="text-orange-600">{{ $money($order->total) }}</span>
                </div>
            </div>
        </section>

        <p class="px-2 text-center text-xs text-gray-400">
            Por segurança, seu telefone e seu endereço não aparecem nesta página.
            Guarde este link: ele é pessoal.
        </p>
    </main>

    <script>
        (function() {
            'use strict';

            const STATUS_URL = '{{ route('tracking.status', $order->tracking_token) }}';
            const SIMULATE_URL = '{{ route('tracking.pay.simulate', $order->tracking_token) }}';
            const CSRF = document.querySelector('meta[name="csrf-token"]').content;
            const POLL_MS = 8000;

            let data = @json($payload);
            let lastJson = '';
            let timer = null;

            const EMOJI = {
                pending: '🕒',
                preparing: '🍳',
                out_for_delivery: '🛵',
                delivered: '✅',
                cancelled: '❌'
            };
            const VARIANT = {
                pending: 'hero-bg',
                preparing: 'hero-bg',
                out_for_delivery: 'hero-bg',
                delivered: 'bg-green-600',
                cancelled: 'bg-red-600'
            };
            const CARD_BASE = 'rounded-2xl p-6 text-white shadow-lg transition-colors duration-500 ';
            const PAY_BADGE = {
                pending: 'bg-yellow-100 text-yellow-800',
                approved: 'bg-green-100 text-green-800',
                declined: 'bg-red-100 text-red-800',
                cancelled: 'bg-gray-200 text-gray-700',
                refunded: 'bg-indigo-100 text-indigo-800'
            };

            const ICON_CHECK =
                '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>';
            const ICON_X =
                '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18L18 6M6 6l12 12"/></svg>';
            const ICON_DOT = '<span class="h-2.5 w-2.5 rounded-full bg-current"></span>';

            const $ = (sel) => document.querySelector(sel);
            const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));

            function stepHtml(step, isLast) {
                const styles = {
                    done: {
                        circle: 'bg-green-500 text-white',
                        label: 'font-semibold text-gray-900',
                        line: 'bg-green-500',
                        icon: ICON_CHECK
                    },
                    current: {
                        circle: 'bg-orange-500 text-white pulse-ring',
                        label: 'font-bold text-orange-600',
                        line: 'bg-gray-200',
                        icon: ICON_DOT
                    },
                    pending: {
                        circle: 'bg-gray-200 text-gray-400',
                        label: 'font-medium text-gray-400',
                        line: 'bg-gray-200',
                        icon: ICON_DOT
                    },
                    cancelled: {
                        circle: 'bg-red-500 text-white',
                        label: 'font-bold text-red-600',
                        line: 'bg-gray-200',
                        icon: ICON_X
                    }
                };
                const s = styles[step.state] || styles.pending;

                return '<li class="flex gap-4">' +
                    '<div class="flex flex-col items-center">' +
                    '<span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full ' + s.circle + '">' + s
                    .icon + '</span>' +
                    (isLast ? '' : '<span class="my-1 min-h-[1.5rem] w-0.5 flex-1 ' + s.line + '"></span>') +
                    '</div>' +
                    '<div class="pb-6">' +
                    '<p class="text-sm ' + s.label + '">' + esc(step.label) + '</p>' +
                    (step.at ? '<p class="text-xs text-gray-500">' + esc(step.at) + '</p>' : '') +
                    '</div>' +
                    '</li>';
            }

            function renderPayment(p) {
                const card = $('#payment-card');

                if (!p) {
                    card.classList.add('is-hidden');
                    return;
                }

                card.classList.remove('is-hidden');

                const badge = $('#pay-badge');
                badge.className = 'rounded-full px-3 py-1 text-xs font-bold ' + (PAY_BADGE[p.status] || PAY_BADGE
                    .pending);
                badge.textContent = p.status_label;

                $('#pay-headline').textContent = p.headline;

                const details = [p.method_label + ' · R$ ' + p.amount];
                if (p.card) details.push(p.card);
                if (p.change_for) details.push('Troco para R$ ' + p.change_for);
                $('#pay-detail').textContent = details.join(' · ');

                const box = $('#pix-box');
                if (p.pix_code) {
                    box.classList.remove('is-hidden');
                    const area = $('#pix-code');
                    if (area.value !== p.pix_code) area.value = p.pix_code;
                    $('#pix-simulate').classList.toggle('is-hidden', !p.can_simulate);
                } else {
                    box.classList.add('is-hidden');
                }
            }

            function render(d) {
                $('#status-card').className = CARD_BASE + (VARIANT[d.status] || 'hero-bg');
                $('#status-emoji').textContent = EMOJI[d.status] || '🕒';
                $('#status-label').textContent = d.label;
                $('#status-message').textContent = d.message;

                const note = $('#delivery-note');
                if (d.delivery_note) {
                    note.textContent = '🛵 ' + d.delivery_note;
                    note.classList.remove('is-hidden');
                } else {
                    note.classList.add('is-hidden');
                }

                const reason = $('#cancel-reason');
                if (d.cancel_reason) {
                    reason.textContent = 'Motivo: ' + d.cancel_reason;
                    reason.classList.remove('is-hidden');
                } else {
                    reason.classList.add('is-hidden');
                }

                renderPayment(d.payment);

                $('#timeline').innerHTML = d.steps
                    .map((step, i) => stepHtml(step, i === d.steps.length - 1))
                    .join('');

                $('#live-note').textContent = d.is_final ? 'Pedido finalizado.' : 'Atualizando automaticamente...';
            }

            function schedule() {
                clearTimeout(timer);
                if (!data.is_final) {
                    timer = setTimeout(poll, POLL_MS);
                }
            }

            async function poll() {
                try {
                    const res = await fetch(STATUS_URL, {
                        headers: {
                            'Accept': 'application/json'
                        },
                        cache: 'no-store'
                    });

                    if (!res.ok) throw new Error('http ' + res.status);

                    data = await res.json();

                    const json = JSON.stringify(data);
                    if (json !== lastJson) {
                        lastJson = json;
                        render(data);
                    }

                    $('#last-check').textContent = new Date().toLocaleTimeString('pt-BR');
                    $('#offline').classList.add('is-hidden');
                } catch (e) {
                    $('#offline').classList.remove('is-hidden');
                }

                schedule();
            }

            // Copiar o código Pix
            $('#pix-copy').addEventListener('click', function() {
                const area = $('#pix-code');
                const button = this;
                area.select();

                const done = function() {
                    button.textContent = 'Copiado!';
                };

                if (navigator.clipboard) {
                    navigator.clipboard.writeText(area.value).then(done).catch(function() {
                        document.execCommand('copy');
                        done();
                    });
                } else {
                    document.execCommand('copy');
                    done();
                }
            });

            // Simula o pagamento do Pix (só existe em ambiente de teste)
            $('#pix-simulate').addEventListener('click', async function() {
                this.disabled = true;

                try {
                    await fetch(SIMULATE_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF
                        }
                    });
                } catch (e) {
                    /* o próximo poll mostra a situação real */ }

                this.disabled = false;
                clearTimeout(timer);
                poll();
            });

            // Ao voltar para a aba, verifica na hora
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && !data.is_final) {
                    clearTimeout(timer);
                    poll();
                }
            });

            lastJson = JSON.stringify(data);
            render(data);
            $('#last-check').textContent = new Date().toLocaleTimeString('pt-BR');
            schedule();
        })();
    </script>
</body>

</html>
