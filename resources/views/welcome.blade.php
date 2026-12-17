@php
    // ===== DADOS DA LOJA (vêm das configurações do painel) =====
    $storeName = $settings->name;
    $whatsappNumber = $settings->whatsapp ?? '';
    $deliveryFee = (float) $settings->delivery_fee;
    $minOrder = (float) $settings->min_order;

    $closedDetail = trim(
        ($storeStatus['message'] ?? '') . ' ' . ($storeStatus['next_open'] ? 'Abrimos ' . $storeStatus['next_open'] . '.' : '')
    );

    $categoryEmojis = [
        'lanches' => '🍔',
        'pizzas' => '🍕',
        'bebidas' => '🥤',
        'sobremesas' => '🍰',
    ];

    $paymentMethods = \App\Enums\PaymentMethod::cases();
    $paymentLabels = collect($paymentMethods)->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all();

    $inputClass = 'w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm placeholder-gray-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-200';
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $settings->primary_color }}">
    @if ($settings->description)
        <meta name="description" content="{{ \Illuminate\Support\Str::limit($settings->description, 155) }}">
    @endif
    <title>{{ $storeName }} - Cardápio</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand-style />

    <style>
        .is-hidden { display: none !important; }
        .no-scrollbar { scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }

        .hero-bg { background: linear-gradient(135deg, var(--color-orange-500, #f97316) 0%, var(--brand-secondary, #ef4444) 100%); }
        .ph-bg { background: linear-gradient(135deg, var(--color-orange-50, #fff7ed) 0%, var(--color-orange-200, #fed7aa) 100%); }

        .cat-pill.is-active { background: var(--color-orange-600, #ea580c); border-color: var(--color-orange-600, #ea580c); color: #fff; }

        .cart-row { max-height: 220px; }
        .cart-row-new { animation: rowIn .25s ease-out both; }
        .cart-row.is-removing {
            opacity: 0;
            transform: translateX(48px);
            max-height: 0;
            padding-top: 0;
            padding-bottom: 0;
            overflow: hidden;
            transition: all .25s ease;
        }

        @keyframes rowIn {
            from { opacity: 0; transform: translateX(24px); }
            to { opacity: 1; transform: none; }
        }

        @keyframes bump {
            0% { transform: scale(1); }
            40% { transform: scale(1.35); }
            100% { transform: scale(1); }
        }
        .bump { animation: bump .3s ease; }

        @media (prefers-reduced-motion: reduce) {
            * { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body id="topo" class="min-h-screen bg-gray-50 text-gray-800 antialiased">

    {{-- ============ HEADER FIXO ============ --}}
    <header class="sticky top-0 z-40 border-b border-gray-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3">
            <a href="#topo" class="flex shrink-0 items-center gap-2">
                @if ($settings->logo_url)
                    <img src="{{ $settings->logo_url }}" alt="Logotipo de {{ $storeName }}" width="36" height="36"
                         class="h-9 w-9 rounded-lg object-cover">
                @endif
                <span class="text-xl font-extrabold tracking-tight text-orange-600 {{ $settings->logo_url ? 'hidden sm:inline' : '' }}">{{ $storeName }}</span>
            </a>

            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>
                </svg>
                <input id="search" type="search" autocomplete="off" placeholder="Buscar no cardápio..."
                       class="w-full rounded-full border border-gray-200 bg-gray-100 py-2.5 pl-10 pr-4 text-sm focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-200">
            </div>

            <button id="open-cart" type="button" aria-label="Abrir carrinho"
                    class="relative shrink-0 rounded-full bg-orange-600 p-2.5 text-white shadow-md shadow-orange-200 transition hover:bg-orange-700 active:scale-95 sm:px-4">
                <span class="flex items-center gap-2">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 01-8 0"/>
                    </svg>
                    <span class="hidden text-sm font-bold sm:inline">Carrinho</span>
                </span>
                <span id="cart-badge" class="is-hidden absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-gray-900 px-1 text-xs font-bold text-white">0</span>
            </button>
        </div>

        {{-- Barra de categorias --}}
        <nav class="border-t border-gray-100" aria-label="Categorias do cardápio">
            <div id="category-bar" class="no-scrollbar relative mx-auto flex max-w-6xl gap-2 overflow-x-auto px-4 py-2.5">
                @foreach ($categories as $category)
                    <a href="#categoria-{{ $category->slug }}" data-cat="{{ $category->slug }}"
                       class="cat-pill inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-gray-200 bg-white px-4 py-1.5 text-sm font-medium text-gray-700 transition hover:border-orange-400 hover:bg-orange-50">
                        <span>{{ $categoryEmojis[$category->slug] ?? '🍽️' }}</span>{{ $category->name }}
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    {{-- Aviso de loja fechada (o cardápio continua visível) --}}
    <div id="store-banner" role="status" class="{{ $storeStatus['is_open'] ? 'is-hidden' : '' }} border-b border-red-200 bg-red-50">
        <div class="mx-auto flex max-w-6xl items-start gap-3 px-4 py-3 text-sm text-red-800">
            <span aria-hidden="true">🔒</span>
            <p>
                <strong>Loja fechada.</strong>
                <span id="store-banner-text">{{ $closedDetail }}</span>
                Você pode consultar o cardápio, mas não é possível fazer pedidos agora.
            </p>
        </div>
    </div>

    {{-- ============ HERO ============ --}}
    <x-storefront.store-hero
    :settings="$settings"
    :store-status="$storeStatus"
    />

    {{-- ============ PRODUTOS ============ --}}
    <main class="mx-auto max-w-6xl space-y-12 px-4 py-10 pb-28 sm:pb-10">
        @forelse ($categories as $category)
            @php $emoji = $categoryEmojis[$category->slug] ?? '🍽️'; @endphp

            <section id="categoria-{{ $category->slug }}" data-cat="{{ $category->slug }}" class="category-section scroll-mt-40">
                <h2 class="mb-5 flex items-center gap-3 text-2xl font-extrabold text-gray-900">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-100 text-xl">{{ $emoji }}</span>
                    {{ $category->name }}
                </h2>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($category->products as $product)
                        <article class="product-card group flex flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl"
                                 data-id="{{ $product->id }}"
                                 data-name="{{ $product->name }}"
                                 data-desc="{{ $product->description }}"
                                 data-price="{{ number_format((float) $product->price, 2, '.', '') }}"
                                 data-emoji="{{ $emoji }}"
                                 data-image="{{ $product->image_url }}">

                            <div class="relative h-44 overflow-hidden">
                                @if ($product->image_url)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" decoding="async"
                                         class="h-full w-full object-cover transition duration-500 group-hover:scale-110">
                                @else
                                    <div class="ph-bg flex h-full w-full items-center justify-center text-6xl transition duration-500 group-hover:scale-110">
                                        {{ $emoji }}
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-1 flex-col p-4">
                                <h3 class="text-lg font-bold text-gray-900">{{ $product->name }}</h3>
                                <p class="mt-1 line-clamp-2 flex-1 text-sm text-gray-500">{{ $product->description }}</p>

                                <div class="mt-4 flex items-center justify-between gap-2">
                                    <span class="text-xl font-extrabold text-orange-600">{{ $product->formatted_price }}</span>
                                    <div data-control></div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <p class="py-20 text-center text-gray-500">Nenhum produto disponível no momento.</p>
        @endforelse

        <div id="no-results" class="is-hidden py-20 text-center">
            <p class="text-5xl">🔍</p>
            <p class="mt-3 font-semibold text-gray-700">Nenhum produto encontrado</p>
            <p class="text-sm text-gray-500">Tente buscar por outro nome.</p>
        </div>
    </main>

    {{-- ============ RODAPÉ ============ --}}
    <footer class="border-t border-gray-200 bg-white py-8 pb-24 text-sm text-gray-600 sm:pb-8">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 sm:grid-cols-3">
            <div>
                <p class="text-base font-extrabold text-gray-900">{{ $storeName }}</p>
                @if ($settings->description)
                    <p class="mt-1 text-gray-500">{{ $settings->description }}</p>
                @endif
                @if ($settings->address)
                    <p class="mt-2">📍 {{ $settings->address }}</p>
                @endif
            </div>

            <div class="space-y-1">
                <p class="font-bold text-gray-900">Contato</p>
                @if ($settings->formatted_phone)
                    <p>📞 <a href="tel:+55{{ preg_replace('/^55/', '', (string) $settings->phone) }}" class="hover:text-orange-600">{{ $settings->formatted_phone }}</a></p>
                @endif
                @if ($settings->whatsapp)
                    <p>💬 <a href="https://wa.me/{{ $settings->whatsapp }}" target="_blank" rel="noopener" class="hover:text-orange-600">WhatsApp</a></p>
                @endif
                @foreach (['instagram_url' => 'Instagram', 'facebook_url' => 'Facebook', 'tiktok_url' => 'TikTok'] as $field => $network)
                    @if ($settings->{$field})
                        <p>🔗 <a href="{{ $settings->{$field} }}" target="_blank" rel="noopener noreferrer" class="hover:text-orange-600">{{ $network }}</a></p>
                    @endif
                @endforeach
            </div>

            <div>
                <details class="rounded-xl border border-gray-200 p-3">
                    <summary class="cursor-pointer font-bold text-gray-900">🕒 Horário de funcionamento</summary>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($weekly as $day)
                            <li class="flex justify-between gap-3 {{ $day['is_today'] ? 'font-bold text-gray-900' : '' }}">
                                <span>{{ $day['label'] }}</span><span>{{ $day['hours'] }}</span>
                            </li>
                        @endforeach
                    </ul>

                    @if (count($specials) > 0)
                        <p class="mt-3 text-xs font-bold uppercase tracking-wide text-gray-400">Datas especiais</p>
                        <ul class="mt-1 space-y-1 text-sm">
                            @foreach ($specials as $special)
                                <li class="flex justify-between gap-3">
                                    <span>{{ $special['date'] }} · {{ $special['name'] }}</span><span>{{ $special['hours'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </details>
            </div>
        </div>

        <div class="mx-auto mt-6 max-w-6xl px-4 text-center text-xs text-gray-400">
            <p>&copy; {{ date('Y') }} {{ $storeName }}. Todos os direitos reservados.</p>
            <p class="mt-2 space-x-4">
                <a href="{{ route('courier.login') }}" class="font-medium hover:text-orange-600">Seja entregador</a>
                <a href="{{ route('admin.login') }}" class="font-medium hover:text-orange-600">Área do restaurante</a>
            </p>
        </div>
    </footer>

    {{-- ============ BARRA FLUTUANTE (MOBILE) ============ --}}
    <div id="mobile-bar" class="fixed inset-x-0 bottom-0 z-30 translate-y-full p-3 transition-transform duration-300 sm:hidden">
        <button id="open-cart-bar" type="button"
                class="w-full rounded-2xl bg-orange-600 px-5 py-3.5 text-white shadow-xl transition active:scale-[0.98]">
            <span class="flex items-center justify-between">
                <span id="bar-count" class="text-sm font-semibold">0 itens</span>
                <span class="font-bold">Ver carrinho</span>
                <span id="bar-total" class="font-bold">R$ 0,00</span>
            </span>
        </button>
    </div>

    {{-- ============ DRAWER DO CARRINHO ============ --}}
    <div id="overlay" class="pointer-events-none fixed inset-0 z-50 bg-black/50 opacity-0 transition-opacity duration-300"></div>

    <aside id="drawer" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="drawer-title"
           class="fixed right-0 top-0 z-50 flex h-full w-full max-w-md translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300 ease-out">

        <div class="flex items-center gap-2 border-b border-gray-100 px-4 py-3">
            <button id="btn-back" type="button" aria-label="Voltar ao carrinho"
                    class="is-hidden rounded-full p-2 text-gray-600 transition hover:bg-gray-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 19l-7-7 7-7"/></svg>
            </button>
            <h2 id="drawer-title" class="flex-1 text-lg font-extrabold text-gray-900">Seu carrinho</h2>
            <button id="btn-close" type="button" aria-label="Fechar carrinho"
                    class="rounded-full p-2 text-gray-600 transition hover:bg-gray-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Etapa 1: itens e cupom --}}
        <div id="step-cart" class="flex-1 overflow-y-auto">
            <div id="cart-empty" class="flex flex-col items-center justify-center px-6 py-20 text-center">
                <p class="text-5xl">🛒</p>
                <p class="mt-3 font-semibold text-gray-700">Seu carrinho está vazio</p>
                <p class="text-sm text-gray-500">Adicione itens do cardápio para começar.</p>
            </div>
            <ul id="cart-items"></ul>

            <div id="coupon-box" class="is-hidden p-4">
                <label for="coupon-input" class="mb-1 block text-sm font-semibold text-gray-700">🏷️ Cupom de desconto</label>
                <div class="flex gap-2">
                    <input id="coupon-input" type="text" maxlength="40" autocomplete="off" autocapitalize="characters"
                           placeholder="Digite o código" class="{{ $inputClass }} uppercase">
                    <button id="coupon-apply" type="button"
                            class="shrink-0 rounded-xl bg-gray-900 px-4 text-sm font-bold text-white transition hover:bg-gray-700 disabled:opacity-60">
                        Aplicar
                    </button>
                </div>
                <p id="coupon-msg" class="is-hidden"></p>
                <button id="coupon-remove" type="button" class="is-hidden mt-1 text-xs font-bold text-red-600 hover:underline">
                    Remover cupom
                </button>
            </div>
        </div>

        {{-- Etapa 2: checkout --}}
        <form id="checkout-form"
      class="is-hidden flex-1 space-y-5 overflow-y-auto p-4"
      autocomplete="on" novalidate>

    {{-- Introdução --}}
    <div class="checkout-intro">
        <span class="checkout-eyebrow">FINALIZAÇÃO DO PEDIDO</span>
        <h3>Falta pouco!</h3>
        <p>Preencha seus dados para receber seu pedido.</p>

        <div class="checkout-progress">
            <span class="checkout-progress-done"></span>
            <span class="checkout-progress-active"></span>
        </div>

        <div class="checkout-progress-labels">
            <span>Carrinho</span>
            <span>Finalização</span>
        </div>
    </div>

    {{-- Dados pessoais --}}
    <section class="checkout-section">

        <h3 class="checkout-section-title">
            <span class="checkout-section-icon">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                </svg>
            </span>
            Seus dados
        </h3>

        <p class="checkout-section-description">
            Informe seus dados para identificarmos seu pedido.
        </p>

        <div class="checkout-fields">

            <div>
                <label for="f-name">Nome completo *</label>

                <input id="f-name"
                       name="name"
                       type="text"
                       autocomplete="name"
                       required
                       maxlength="80"
                       placeholder="Digite seu nome"
                       class="{{ $inputClass }}">
            </div>

            <div>
                <label for="f-phone">Telefone / WhatsApp *</label>

                <input id="f-phone"
                       name="phone"
                       type="tel"
                       inputmode="tel"
                       autocomplete="tel-national"
                       required
                       maxlength="20"
                       placeholder="(88) 99999-9999"
                       class="{{ $inputClass }}">

                <small class="checkout-field-hint">
                    Utilizaremos este número para contato sobre o pedido.
                </small>
            </div>

        </div>
    </section>

    {{-- Endereço de entrega --}}
    <section class="checkout-section">

        <h3 class="checkout-section-title">
            <span class="checkout-section-icon">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>
                    <circle cx="12" cy="10" r="3"/>
                </svg>
            </span>
            Endereço de entrega
        </h3>

        <p class="checkout-section-description">
            Onde devemos entregar seu pedido?
        </p>

        <div class="checkout-fields">

            <div class="checkout-address-row">

                <div>
                    <label for="f-street">Rua / Avenida *</label>

                    <input id="f-street"
                           name="street"
                           type="text"
                           autocomplete="address-line1"
                           required
                           maxlength="120"
                           placeholder="Nome da rua"
                           class="{{ $inputClass }}">
                </div>

                <div>
                    <label for="f-number">Número *</label>

                    <input id="f-number"
                           name="number"
                           type="text"
                           required
                           maxlength="10"
                           placeholder="123"
                           class="{{ $inputClass }}">
                </div>

            </div>

            <div>
                <label for="f-neighborhood">Bairro *</label>

                <input id="f-neighborhood"
                       name="neighborhood"
                       type="text"
                       required
                       maxlength="80"
                       placeholder="Ex.: Centro"
                       class="{{ $inputClass }}">
            </div>

            <div>
                <label for="f-complement">
                    Complemento / Referência
                </label>

                <input id="f-complement"
                       name="complement"
                       type="text"
                       autocomplete="address-line2"
                       maxlength="80"
                       placeholder="Apartamento, bloco ou referência"
                       class="{{ $inputClass }}">

                <small class="checkout-field-hint">
                    Opcional. Ajude o entregador a localizar o endereço.
                </small>
            </div>

            </div>

            <div class="checkout-delivery-info">
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3 2"/>
            </svg>

            <div>
                <strong>Previsão de entrega</strong>
                <span>{{ $settings->eta_label }}</span>
            </div>
            </div>

            </section>

            {{-- Forma de pagamento --}}
            
<section class="checkout-section checkout-payment">

    <h3 class="checkout-section-title">
        <span class="checkout-section-icon">
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true">
                <rect x="2" y="5" width="20" height="14" rx="3"/>
                <path d="M2 10h20M6 15h4"/>
            </svg>
        </span>
        Forma de pagamento
    </h3>

    <p class="checkout-section-description">
        Como deseja pagar seu pedido?
    </p>

    <fieldset class="checkout-payment-fieldset">

        <legend class="sr-only">
            Selecione a forma de pagamento
        </legend>

        <div class="checkout-payment-grid">

            @foreach ($paymentMethods as $method)

                <label class="checkout-payment-option cursor-pointer">

                    <input type="radio"
                           name="payment"
                           value="{{ $method->value }}"
                           class="peer sr-only"
                           required
                           {{ $loop->first ? 'checked' : '' }}>

                    <span class="checkout-payment-card">

                        <span class="checkout-payment-top">

                            <span class="checkout-payment-icon">

                                @switch($method->value)

                                    @case('pix')
                                        <svg viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.7"
                                             stroke-linecap="round"
                                             stroke-linejoin="round"
                                             aria-hidden="true">
                                            <rect x="3" y="3" width="6" height="6" rx="1"/>
                                            <rect x="15" y="3" width="6" height="6" rx="1"/>
                                            <rect x="3" y="15" width="6" height="6" rx="1"/>
                                            <path d="M15 15h3v3h3v3h-6zM12 3v6M3 12h6M12 12h3M18 12h3M12 18v3"/>
                                        </svg>
                                        @break

                                    @case('credit_card')
                                    @case('debit_card')
                                        <svg viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.7"
                                             stroke-linecap="round"
                                             stroke-linejoin="round"
                                             aria-hidden="true">
                                            <rect x="2" y="4" width="20" height="16" rx="3"/>
                                            <path d="M2 9h20M6 15h4M14 15h4"/>
                                        </svg>
                                        @break

                                    @case('cash')
                                        <svg viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.7"
                                             stroke-linecap="round"
                                             stroke-linejoin="round"
                                             aria-hidden="true">
                                            <rect x="2" y="5" width="20" height="14" rx="2"/>
                                            <circle cx="12" cy="12" r="3"/>
                                            <path d="M6 12h.01M18 12h.01"/>
                                        </svg>
                                        @break

                                    @default
                                        <svg viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.7"
                                             aria-hidden="true">
                                            <rect x="3" y="5" width="18" height="14" rx="3"/>
                                            <path d="M3 10h18"/>
                                        </svg>

                                @endswitch

                            </span>

                            <span class="checkout-payment-check">
                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="3"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">
                                    <path d="m5 12 4 4L19 6"/>
                                </svg>
                            </span>

                        </span>

                        <span class="checkout-payment-name">
                            {{ $method->label() }}
                        </span>

                        <small class="checkout-payment-description">
                            @if ($method->value === 'pix')
                                Pagamento instantâneo
                            @elseif ($method->isPrepaid())
                                Pague agora
                            @else
                                Pague na entrega
                            @endif
                        </small>

                    </span>

                </label>

            @endforeach

        </div>

    </fieldset>

            </section>

            <div id="pay-pix" class="rounded-xl bg-orange-50 px-3 py-2 text-xs text-orange-800">
                O código Pix aparece na próxima tela. O restaurante começa a preparar assim que o pagamento for confirmado.
            </div>

            <div id="pay-card" class="is-hidden space-y-3">
                <div>
                    <label for="f-card-number" class="mb-1 block text-sm font-semibold text-gray-700">Número do cartão *</label>
                    <input id="f-card-number" name="card_number" type="text" inputmode="numeric" autocomplete="cc-number"
                           maxlength="23" placeholder="0000 0000 0000 0000" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="f-card-name" class="mb-1 block text-sm font-semibold text-gray-700">Nome impresso no cartão *</label>
                    <input id="f-card-name" name="card_name" type="text" autocomplete="cc-name" maxlength="60" class="{{ $inputClass }}">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="f-card-expiry" class="mb-1 block text-sm font-semibold text-gray-700">Validade *</label>
                        <input id="f-card-expiry" name="card_expiry" type="text" inputmode="numeric" autocomplete="cc-exp"
                               maxlength="5" placeholder="MM/AA" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="f-card-cvv" class="mb-1 block text-sm font-semibold text-gray-700">CVV *</label>
                        <input id="f-card-cvv" name="card_cvv" type="password" inputmode="numeric" autocomplete="cc-csc"
                               maxlength="4" placeholder="000" class="{{ $inputClass }}">
                    </div>
                </div>
                <p class="text-xs text-gray-400">Os dados do cartão não são salvos. Só guardamos a bandeira e os 4 últimos dígitos.</p>
                @if (config('pedeai.payments.allow_simulation'))
                    <p class="rounded-lg bg-yellow-50 px-3 py-2 text-xs text-yellow-800">
                        <strong>Ambiente de testes.</strong> Aprovado: 4242 4242 4242 4242 · Recusado: 4000 0000 0000 0002. Qualquer validade futura e CVV.
                    </p>
                @endif
            </div>

            <div id="pay-cash" class="is-hidden space-y-3">
                <p class="text-sm font-semibold text-gray-700">Precisa de troco?</p>
                <div class="grid grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="needs_change" value="0" class="peer sr-only" checked>
                        <span class="block rounded-xl border-2 border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-semibold text-gray-600 transition peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700">Não preciso</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="needs_change" value="1" class="peer sr-only">
                        <span class="block rounded-xl border-2 border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-semibold text-gray-600 transition peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700">Preciso de troco</span>
                    </label>
                </div>
                <div id="change-wrap" class="is-hidden">
                    <label for="f-change" class="mb-1 block text-sm font-semibold text-gray-700">Troco para quanto? *</label>
                    <input id="f-change" name="change" type="text" inputmode="decimal" maxlength="12" placeholder="Ex.: 50,00" class="{{ $inputClass }}">
                </div>
            </div>

            <div>
                <label for="f-notes" class="mb-1 block text-sm font-semibold text-gray-700">Observações (opcional)</label>
                <textarea id="f-notes" name="notes" rows="2" maxlength="200" placeholder="Ex.: sem cebola, tocar a campainha..." class="{{ $inputClass }}"></textarea>
            </div>

            {{-- Resumo antes de confirmar --}}
            <div id="order-summary" class="rounded-2xl border border-gray-200 bg-gray-50 p-4"></div>
        </form>

        {{-- Rodapé com totais --}}
        <div id="drawer-footer" class="is-hidden border-t border-gray-100 bg-white p-4 shadow-[0_-8px_20px_rgba(0,0,0,0.04)]">
            <p id="min-order-note" class="is-hidden mb-3 rounded-lg bg-yellow-50 px-3 py-2 text-xs font-semibold text-yellow-800"></p>

            <dl class="mb-3 space-y-1 text-sm">
                <div class="flex justify-between text-gray-600"><dt>Subtotal</dt><dd id="subtotal">R$ 0,00</dd></div>
                <div id="row-discount" class="is-hidden flex justify-between font-semibold text-green-700"><dt>Desconto</dt><dd id="discount">R$ 0,00</dd></div>
                <div class="flex justify-between text-gray-600"><dt>Taxa de entrega</dt><dd id="fee">R$ 0,00</dd></div>
                <div class="flex justify-between pt-1 text-base font-extrabold text-gray-900"><dt>Total</dt><dd id="total" class="text-orange-600">R$ 0,00</dd></div>
            </dl>

            <button id="btn-continue" type="button"
                    class="block w-full rounded-xl bg-orange-600 py-3.5 text-center font-bold text-white transition hover:bg-orange-700 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
                Continuar
            </button>

            <button id="btn-send" type="button"
                    class="is-hidden w-full rounded-xl bg-green-600 py-3.5 font-bold text-white transition hover:bg-green-700 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
                <span class="flex items-center justify-center gap-2">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
                    Confirmar pedido
                </span>
            </button>
        </div>
    </aside>

    {{-- Toast --}}
    <div id="toast" role="status"
         class="pointer-events-none fixed bottom-24 left-1/2 z-[60] max-w-[90%] -translate-x-1/2 translate-y-4 rounded-full bg-gray-900 px-4 py-2 text-center text-sm font-medium text-white opacity-0 shadow-lg transition duration-300 sm:bottom-8"></div>

    <script>
    (function () {
        'use strict';

        // ===== CONFIG =====
        const DELIVERY_FEE = {{ number_format($deliveryFee, 2, '.', '') }};
        const MIN_ORDER = {{ number_format($minOrder, 2, '.', '') }};
        const WHATSAPP = '{{ $whatsappNumber }}';
        const STORE_NAME = @json($storeName);
        const ORDER_URL = '{{ route('orders.store') }}';
        const QUOTE_URL = '{{ route('checkout.quote') }}';
        const STORE_STATUS_URL = '{{ route('store.status') }}';
        const KEY_CART = 'pedeai_cart';
        const KEY_CUSTOMER = 'pedeai_customer';
        const KEY_COUPON = 'pedeai_coupon';
        const PAYMENT_LABELS = @json($paymentLabels);
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;

        // ===== HELPERS =====
        const $ = (sel, root = document) => root.querySelector(sel);
        const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
        const fmt = (v) => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
        const money = (v) => fmt(v).replace(/\u00a0/g, ' ');
        const norm = (s) => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const newKey = () => (window.crypto && crypto.randomUUID)
            ? crypto.randomUUID()
            : 'k' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);

        const ICON_PLUS = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>';
        const ICON_MINUS = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg>';
        const ICON_TRASH = '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2M10 11v6M14 11v6"/></svg>';

        // ===== PRODUTOS (lidos do HTML renderizado pelo Blade) =====
        const products = {};
        $$('.product-card').forEach((card) => {
            const d = card.dataset;
            products[d.id] = {
                id: d.id,
                name: d.name,
                price: parseFloat(d.price),
                emoji: d.emoji,
                image: d.image || '',
                search: norm(d.name + ' ' + (d.desc || '')),
                el: card
            };
        });

        // ===== ESTADO =====
        let cart = {};
        let step = 'cart';
        let renderedIds = new Set();
        let quote = null;          // valores confirmados pelo servidor (quando há cupom)
        let couponCode = '';
        let quoteTimer = null;
        let idemKey = null;        // chave anti-duplicidade da tentativa de checkout
        let sending = false;
        let store = @json($storeStatus); // situação da loja (aberta/fechada)

        try {
            const saved = JSON.parse(localStorage.getItem(KEY_CART) || '{}');
            Object.keys(saved).forEach((id) => {
                const q = Math.min(50, parseInt(saved[id], 10) || 0);
                if (products[id] && q > 0) cart[id] = q;
            });
            couponCode = localStorage.getItem(KEY_COUPON) || '';
        } catch (e) { /* ignora */ }

        const persist = () => {
            try { localStorage.setItem(KEY_CART, JSON.stringify(cart)); } catch (e) { /* ignora */ }
        };

        const count = () => Object.values(cart).reduce((a, b) => a + b, 0);
        const subtotal = () => Object.keys(cart).reduce((s, id) => s + products[id].price * cart[id], 0);
        const itemsPayload = () => Object.keys(cart).map((id) => ({ product_id: parseInt(id, 10), quantity: cart[id] }));

        // Valores mostrados: do servidor quando há cupom; senão, uma prévia local
        function totals() {
            if (quote) {
                return { subtotal: quote.subtotal, discount: quote.discount, fee: quote.delivery_fee, total: quote.total };
            }
            const sub = subtotal();
            const fee = count() > 0 ? DELIVERY_FEE : 0;
            return { subtotal: sub, discount: 0, fee: fee, total: sub + fee };
        }

        // ===== TEMPLATES =====
        const ADD_BTN = '<button type="button" data-action="add" class="inline-flex items-center gap-1.5 rounded-full bg-orange-600 px-4 py-2 text-sm font-bold text-white shadow-md shadow-orange-200 transition hover:bg-orange-700 active:scale-95">' + ICON_PLUS + ' Adicionar</button>';
        const ADD_BTN_CLOSED = '<button type="button" disabled class="cursor-not-allowed rounded-full bg-gray-200 px-4 py-2 text-sm font-bold text-gray-500">Loja fechada</button>';

        const stepper = (qty) =>
            '<div class="inline-flex items-center rounded-full border border-orange-200 bg-orange-50">' +
                '<button type="button" data-action="dec" aria-label="Diminuir quantidade" class="flex h-9 w-9 items-center justify-center rounded-full text-orange-600 transition hover:bg-orange-100 active:scale-90">' + ICON_MINUS + '</button>' +
                '<span class="w-6 text-center text-sm font-bold text-orange-700">' + qty + '</span>' +
                '<button type="button" data-action="inc" aria-label="Aumentar quantidade" class="flex h-9 w-9 items-center justify-center rounded-full text-orange-600 transition hover:bg-orange-100 active:scale-90">' + ICON_PLUS + '</button>' +
            '</div>';

        const rowHtml = (p, qty, isNew) => {
            const thumb = p.image
                ? '<img src="' + esc(p.image) + '" alt="" class="h-full w-full object-cover">'
                : p.emoji;
            return '<li class="cart-row ' + (isNew ? 'cart-row-new' : '') + ' flex items-center gap-3 border-b border-gray-100 px-4 py-3" data-id="' + p.id + '">' +
                '<div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-orange-50 text-2xl">' + thumb + '</div>' +
                '<div class="min-w-0 flex-1">' +
                    '<p class="truncate text-sm font-semibold text-gray-900">' + esc(p.name) + '</p>' +
                    '<p class="mb-1 text-sm font-bold text-orange-600">' + fmt(p.price * qty) + '</p>' +
                    stepper(qty) +
                '</div>' +
                '<button type="button" data-action="remove" aria-label="Remover ' + esc(p.name) + '" class="rounded-full p-2 text-gray-400 transition hover:bg-red-50 hover:text-red-500">' + ICON_TRASH + '</button>' +
            '</li>';
        };

        // ===== SITUAÇÃO DA LOJA =====
        function closedDetail() {
            const parts = [];
            if (store.message) parts.push(store.message.replace(/\.$/, '') + '.');
            if (store.next_open) parts.push('Abrimos ' + store.next_open + '.');
            return parts.join(' ');
        }

        function updateCheckoutButtons() {
            const sub = subtotal();
            const belowMin = MIN_ORDER > 0 && sub < MIN_ORDER && count() > 0;

            const cont = $('#btn-continue');
            cont.disabled = !store.is_open || belowMin;
            cont.textContent = !store.is_open ? 'Loja fechada' : 'Continuar';

            $('#btn-send').disabled = !store.is_open || sending;

            const note = $('#min-order-note');
            if (belowMin) {
                note.textContent = 'Pedido mínimo de ' + fmt(MIN_ORDER) + '. Faltam ' + fmt(MIN_ORDER - sub) + '.';
                note.classList.remove('is-hidden');
            } else {
                note.classList.add('is-hidden');
            }
        }

        function applyStoreState() {
            $('#store-banner').classList.toggle('is-hidden', store.is_open);
            $('#store-banner-text').textContent = closedDetail();

            const pill = $('#store-pill');
            pill.textContent = '● ' + (store.is_open ? 'Loja aberta' + (store.closes_at ? ' · até ' + store.closes_at : '') : 'Loja fechada');
            pill.className = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold text-white sm:text-sm ' + (store.is_open ? 'bg-green-600' : 'bg-red-600');

            Object.values(products).forEach(renderControl);
            updateCheckoutButtons();
        }

        async function refreshStoreStatus() {
            try {
                const res = await fetch(STORE_STATUS_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (res.ok) {
                    store = await res.json();
                    applyStoreState();
                }
            } catch (e) { /* mantém o último estado conhecido */ }
        }

        setInterval(() => { if (!document.hidden) refreshStoreStatus(); }, 60000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshStoreStatus(); });

        // ===== RENDER =====
        function renderControl(p) {
            const box = $('[data-control]', p.el);
            const qty = cart[p.id] || 0;
            box.innerHTML = qty > 0 ? stepper(qty) : (store.is_open ? ADD_BTN : ADD_BTN_CLOSED);
        }

        function renderTotals() {
            const t = totals();
            $('#subtotal').textContent = fmt(t.subtotal);
            $('#fee').textContent = fmt(t.fee);
            $('#total').textContent = fmt(t.total);
            $('#discount').textContent = '- ' + fmt(t.discount);
            $('#row-discount').classList.toggle('is-hidden', !(t.discount > 0));
            $('#bar-total').textContent = fmt(t.subtotal - t.discount);
            updateCheckoutButtons();
            renderSummary();
        }

        function renderDrawer(n) {
            const ids = Object.keys(cart);
            $('#cart-items').innerHTML = ids
                .map((id) => rowHtml(products[id], cart[id], !renderedIds.has(id)))
                .join('');
            renderedIds = new Set(ids);

            $('#cart-empty').classList.toggle('is-hidden', ids.length > 0);
            $('#coupon-box').classList.toggle('is-hidden', ids.length === 0);
            $('#drawer-footer').classList.toggle('is-hidden', n === 0);

            renderTotals();

            if (n === 0 && step === 'checkout') goStep('cart');
        }

        function renderAll(changedId) {
            const n = count();

            // Mudou o carrinho: o desconto precisa ser recalculado pelo servidor
            if (couponCode && n > 0) {
                quote = null;
                scheduleQuote();
            } else {
                quote = null;
            }

            const badge = $('#cart-badge');
            badge.textContent = n;
            badge.classList.toggle('is-hidden', n === 0);

            $('#bar-count').textContent = n + (n === 1 ? ' item' : ' itens');
            $('#mobile-bar').classList.toggle('translate-y-full', n === 0);

            const list = changedId && products[changedId] ? [products[changedId]] : Object.values(products);
            list.forEach(renderControl);

            renderDrawer(n);
            persist();
        }

        function bump() {
            const badge = $('#cart-badge');
            badge.classList.remove('bump');
            void badge.offsetWidth;
            badge.classList.add('bump');
        }

        // ===== AÇÕES DO CARRINHO =====
        function setQty(id, qty) {
            if (qty <= 0) delete cart[id];
            else cart[id] = Math.min(50, qty);
            renderAll(id);
        }

        function removeItem(id, animate) {
            const row = $('#cart-items [data-id="' + id + '"]');
            if (animate && row) {
                row.classList.add('is-removing');
                setTimeout(() => setQty(id, 0), 250);
            } else {
                setQty(id, 0);
            }
        }

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const holder = btn.closest('[data-id]');
            if (!holder) return;

            const id = holder.dataset.id;
            const action = btn.dataset.action;
            const inDrawer = !!btn.closest('#cart-items');

            if (action === 'add' || action === 'inc') {
                if (!store.is_open) {
                    toast('A loja está fechada no momento.');
                    return;
                }
                setQty(id, (cart[id] || 0) + 1);
                bump();
            } else if (action === 'dec') {
                const q = (cart[id] || 0) - 1;
                if (q <= 0) removeItem(id, inDrawer);
                else setQty(id, q);
            } else if (action === 'remove') {
                removeItem(id, inDrawer);
            }
        });

        // ===== DRAWER =====
        const drawer = $('#drawer');
        const overlay = $('#overlay');

        function goStep(s) {
            step = s;
            const inCart = s === 'cart';
            $('#step-cart').classList.toggle('is-hidden', !inCart);
            $('#checkout-form').classList.toggle('is-hidden', inCart);
            $('#btn-continue').classList.toggle('is-hidden', !inCart);
            $('#btn-send').classList.toggle('is-hidden', inCart);
            $('#btn-back').classList.toggle('is-hidden', inCart);
            $('#drawer-title').textContent = inCart ? 'Seu carrinho' : 'Finalizar pedido';
            renderSummary();
        }

        function openCart() {
            goStep('cart');
            drawer.classList.remove('translate-x-full');
            drawer.setAttribute('aria-hidden', 'false');
            overlay.classList.remove('pointer-events-none', 'opacity-0');
            overlay.classList.add('opacity-100');
            document.body.classList.add('overflow-hidden');
        }

        function closeCart() {
            drawer.classList.add('translate-x-full');
            drawer.setAttribute('aria-hidden', 'true');
            overlay.classList.add('pointer-events-none', 'opacity-0');
            overlay.classList.remove('opacity-100');
            document.body.classList.remove('overflow-hidden');
        }

        $('#open-cart').addEventListener('click', openCart);
        $('#open-cart-bar').addEventListener('click', openCart);
        $('#btn-close').addEventListener('click', closeCart);
        overlay.addEventListener('click', closeCart);
        $('#btn-back').addEventListener('click', () => goStep('cart'));
        $('#btn-continue').addEventListener('click', () => {
            if (count() > 0 && store.is_open) goStep('checkout');
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeCart(); });

        // ===== TOAST =====
        let toastTimer;
                function toast(msg, type = 'info') {
            const el = $('#toast');

            const icons = {
                success: `
                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 3 3 5-6"/>
                    </svg>
                `,
                error: `
                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v6M12 16h.01"/>
                    </svg>
                `,
                info: `
                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11v5M12 8h.01"/>
                    </svg>
                `
            };

            el.dataset.type = type;

            el.setAttribute(
                'role',
                type === 'error' ? 'alert' : 'status'
            );

            el.innerHTML = `
                <span class="checkout-toast-icon">
                    ${icons[type] || icons.info}
                </span>

                <span class="checkout-toast-message">
                    ${esc(msg)}
                </span>
            `;

            el.classList.remove('opacity-0', 'translate-y-4');
            el.classList.add('opacity-100', 'translate-y-0');

            clearTimeout(toastTimer);

            toastTimer = setTimeout(() => {
                el.classList.add('opacity-0', 'translate-y-4');
                el.classList.remove('opacity-100', 'translate-y-0');
            }, 4500);
        }

        // ===== BUSCA EM TEMPO REAL =====
        const search = $('#search');

        function applyFilter() {
            const q = norm(search.value.trim());
            let total = 0;

            $$('.category-section').forEach((sec) => {
                let visible = 0;
                $$('.product-card', sec).forEach((card) => {
                    const ok = !q || products[card.dataset.id].search.includes(q);
                    card.classList.toggle('is-hidden', !ok);
                    if (ok) visible++;
                });
                sec.classList.toggle('is-hidden', visible === 0);

                const pill = $('.cat-pill[data-cat="' + sec.dataset.cat + '"]');
                if (pill) pill.classList.toggle('is-hidden', visible === 0);

                total += visible;
            });

            $('#no-results').classList.toggle('is-hidden', total > 0);
        }

        search.addEventListener('input', applyFilter);

        // ===== CATEGORIA ATIVA AO ROLAR =====
        const pills = $$('.cat-pill');
        const bar = $('#category-bar');
        let activeSlug = null;

        function setActive(slug) {
            if (slug === activeSlug) return;
            activeSlug = slug;
            pills.forEach((p) => {
                const on = p.dataset.cat === slug;
                p.classList.toggle('is-active', on);
                if (on) {
                    bar.scrollTo({ left: p.offsetLeft - (bar.clientWidth - p.offsetWidth) / 2, behavior: 'smooth' });
                }
            });
        }

        if (pills.length) setActive(pills[0].dataset.cat);

        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach((en) => {
                    if (en.isIntersecting) setActive(en.target.dataset.cat);
                });
            }, { rootMargin: '-150px 0px -60% 0px' });
            $$('.category-section').forEach((s) => io.observe(s));
        }

        // ===== FORMULÁRIO =====
        const form = $('#checkout-form');

        try {
            const c = JSON.parse(localStorage.getItem(KEY_CUSTOMER) || '{}');
            ['name', 'phone', 'street', 'number', 'neighborhood', 'complement'].forEach((k) => {
                if (c[k] && form.elements[k]) form.elements[k].value = c[k];
            });
        } catch (e) { /* ignora */ }

        const val = (k) => (form.elements[k].value || '').trim();

        function phoneDigits() {
            const d = val('phone').replace(/\D/g, '');
            return d.length >= 10 ? d : null;
        }

        // Mostra só os campos da forma de pagamento escolhida
        function syncPayment() {
            const method = form.elements['payment'].value;
            const isCard = method === 'credit_card' || method === 'debit_card';
            const isCash = method === 'cash';
            const needsChange = isCash && form.elements['needs_change'].value === '1';

            $('#pay-pix').classList.toggle('is-hidden', method !== 'pix');
            $('#pay-card').classList.toggle('is-hidden', !isCard);
            $('#pay-cash').classList.toggle('is-hidden', !isCash);
            $('#change-wrap').classList.toggle('is-hidden', !needsChange);

            ['card_number', 'card_name', 'card_expiry', 'card_cvv'].forEach((n) => { form.elements[n].required = isCard; });
            form.elements['change'].required = needsChange;

            renderSummary();
        }

        form.addEventListener('change', syncPayment);

        // Máscaras do cartão
        form.addEventListener('input', (e) => {
            const t = e.target;

            if (t.name === 'card_number') {
                t.value = t.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
            } else if (t.name === 'card_expiry') {
                const d = t.value.replace(/\D/g, '').slice(0, 4);
                t.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
            } else if (t.name === 'card_cvv') {
                t.value = t.value.replace(/\D/g, '').slice(0, 4);
            }

            renderSummary();
        });

        // ===== RESUMO ANTES DE CONFIRMAR =====
                // ===== RESUMO ANTES DE CONFIRMAR =====
        function renderSummary() {
            if (step !== 'checkout') return;

            const t = totals();
            const method = form.elements['payment'].value;
            const needsChange = method === 'cash'
                && form.elements['needs_change'].value === '1';

            const rows = Object.keys(cart).map((id) => {
                const product = products[id];
                const qty = cart[id];

                const image = product.image
                    ? `<img src="${esc(product.image)}"
                            alt="${esc(product.name)}"
                            loading="lazy"
                            decoding="async">`
                    : `<svg viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5">
                            <rect x="3" y="3" width="18" height="18" rx="3"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <path d="m21 15-5-5L5 21"/>
                       </svg>`;

                return `
                    <li class="summary-product">

                        <div class="summary-product-image">
                            ${image}
                        </div>

                        <div class="summary-product-info">
                            <strong>${esc(product.name)}</strong>
                            <small>
                                ${qty} ${qty === 1 ? 'unidade' : 'unidades'}
                            </small>
                        </div>

                        <strong class="summary-product-price">
                            ${fmt(product.price * qty)}
                        </strong>

                    </li>
                `;
            }).join('');

            const street = val('street');
            const number = val('number');
            const hood = val('neighborhood');
            const complement = val('complement');

            const address = street
                ? esc(
                    street
                    + (number ? ', ' + number : '')
                    + (hood ? ' - ' + hood : '')
                    + (complement ? ' · ' + complement : '')
                )
                : 'Preencha o endereço acima.';

            let payNote = '';

            if (method === 'pix') {
                payNote = 'O código Pix será apresentado na próxima tela.';
            } else if (method === 'cash') {
                payNote = needsChange && val('change')
                    ? 'Troco para R$ ' + esc(val('change')) + '.'
                    : 'Pagamento na entrega.';
            } else {
                payNote = 'Pagamento com cartão na confirmação.';
            }

            const discountHtml = t.discount > 0
                ? `
                    <div class="summary-value summary-discount">
                        <span>
                            Desconto
                            ${couponCode ? '(' + esc(couponCode) + ')' : ''}
                        </span>
                        <strong>- ${fmt(t.discount)}</strong>
                    </div>
                `
                : '';

            $('#order-summary').innerHTML = `

                <div class="summary-header">

                    <span class="checkout-section-icon">
                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8"
                             stroke-linecap="round"
                             stroke-linejoin="round">
                            <path d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Z"/>
                            <path d="M9 8h6M9 12h6M9 16h4"/>
                        </svg>
                    </span>

                    <div>
                        <h3>Resumo do pedido</h3>
                        <p>Confira os itens antes de confirmar.</p>
                    </div>

                </div>

                <ul class="summary-products">
                    ${rows}
                </ul>

                <div class="summary-values">

                    <div class="summary-value">
                        <span>Subtotal</span>
                        <strong>${fmt(t.subtotal)}</strong>
                    </div>

                    ${discountHtml}

                    <div class="summary-value">
                        <span>Taxa de entrega</span>
                        <strong>${fmt(t.fee)}</strong>
                    </div>

                    <div class="summary-total">
                        <span>Total do pedido</span>
                        <strong>${fmt(t.total)}</strong>
                    </div>

                </div>

                <div class="summary-details">

                    <div class="summary-detail">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8"
                             stroke-linecap="round"
                             stroke-linejoin="round">
                            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>

                        <div>
                            <strong>Endereço de entrega</strong>
                            <p>${address}</p>
                        </div>

                    </div>

                    <div class="summary-detail">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8"
                             stroke-linecap="round"
                             stroke-linejoin="round">
                            <rect x="2" y="5" width="20" height="14" rx="3"/>
                            <path d="M2 10h20M6 15h4"/>
                        </svg>

                        <div>
                            <strong>
                                ${esc(PAYMENT_LABELS[method] || method)}
                            </strong>
                            <p>${payNote}</p>
                        </div>

                    </div>

                </div>

                <div class="summary-notice">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         stroke-linecap="round"
                         stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11v5M12 8h.01"/>
                    </svg>

                    <p>
                        Os valores finais são validados pelo servidor
                        na confirmação do pedido.
                    </p>

                </div>
            `;
        }

        // ===== CUPOM (validado pelo servidor) =====
        function setCouponMessage(text, isError) {
            const el = $('#coupon-msg');
            el.textContent = text;
            el.className = 'mt-2 text-sm font-medium ' + (isError ? 'text-red-600' : 'text-green-700');
        }

        function clearCoupon() {
            couponCode = '';
            quote = null;
            try { localStorage.removeItem(KEY_COUPON); } catch (e) { /* ignora */ }
            $('#coupon-input').value = '';
            $('#coupon-msg').className = 'is-hidden';
            $('#coupon-remove').classList.add('is-hidden');
            renderTotals();
        }

        function scheduleQuote() {
            clearTimeout(quoteTimer);
            quoteTimer = setTimeout(requestQuote, 250);
        }

        async function requestQuote() {
            if (!couponCode || count() === 0) {
                quote = null;
                renderTotals();
                return;
            }

            try {
                const res = await fetch(QUOTE_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ items: itemsPayload(), coupon_code: couponCode, customer_phone: phoneDigits() })
                });
                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    const msg = (data.errors ? Object.values(data.errors)[0][0] : data.message) || 'Cupom inválido.';
                    clearCoupon();
                    setCouponMessage(msg, true);
                    return;
                }

                quote = data;
                try { localStorage.setItem(KEY_COUPON, couponCode); } catch (e) { /* ignora */ }
                $('#coupon-input').value = couponCode;
                $('#coupon-remove').classList.remove('is-hidden');
                if (data.coupon) setCouponMessage('Cupom ' + data.coupon.code + ' aplicado: ' + data.coupon.description + '.', false);
                renderTotals();
            } catch (e) {
                quote = null;
                renderTotals();
            }
        }

        async function applyCoupon() {
            const code = $('#coupon-input').value.trim().toUpperCase();

            if (!code) {
                setCouponMessage('Digite o código do cupom.', true);
                return;
            }
            if (count() === 0) return;

            couponCode = code;
            $('#coupon-apply').disabled = true;
            await requestQuote();
            $('#coupon-apply').disabled = false;
        }

        $('#coupon-apply').addEventListener('click', applyCoupon);
        $('#coupon-remove').addEventListener('click', clearCoupon);
        $('#coupon-input').addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyCoupon();
            }
        });

        // ===== CONFIRMAR PEDIDO =====
        $('#btn-send').addEventListener('click', async () => {
            if (sending || count() === 0) return;

            if (!store.is_open) {
                toast('A loja está fechada no momento.');
                return;
            }

            if (!form.reportValidity()) return;

            const payment = form.elements['payment'].value;
            const isCard = payment === 'credit_card' || payment === 'debit_card';
            const needsChange = payment === 'cash' && form.elements['needs_change'].value === '1';
            const btn = $('#btn-send');
            const originalLabel = btn.innerHTML;

            if (!idemKey) idemKey = newKey();

            const payload = {
                customer_name: val('name'),
                customer_phone: val('phone'),
                street: val('street'),
                number: val('number'),
                neighborhood: val('neighborhood'),
                complement: val('complement'),
                payment_method: payment,
                needs_change: needsChange,
                change_for: needsChange ? val('change') : null,
                coupon_code: couponCode || null,
                notes: val('notes'),
                idempotency_key: idemKey,
                items: itemsPayload()
            };

            if (isCard) {
                payload.card = {
                    number: val('card_number'),
                    name: val('card_name'),
                    expiry: val('card_expiry'),
                    cvv: val('card_cvv')
                };
            }

                        sending = true;
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            btn.classList.add('is-processing');

            btn.innerHTML = `
                <span class="checkout-processing-content">

                    <span class="checkout-spinner"
                          aria-hidden="true"></span>

                    <span>Processando pedido...</span>

                </span>
            `;

            // Abre a aba do WhatsApp já no clique (evita bloqueio de pop-up no celular)
            const waWindow = window.open('about:blank', '_blank');

            try {
                const response = await fetch(ORDER_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify(payload)
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    let msg = data.message || 'Não foi possível enviar o pedido. Tente novamente.';
                    if (response.status === 419) msg = 'Sessão expirada. Recarregue a página e tente de novo.';
                    if (data.errors) msg = Object.values(data.errors)[0][0];
                    if (data.payment_declined) idemKey = null; // nova tentativa = novo pedido
                    throw new Error(msg);
                }

                const order = data.order;
                const pay = order.payment;
                const itemLines = order.items.map((i) => '• ' + i.quantity + 'x ' + i.name + ' — ' + money(i.total));

                const lines = [
                    '*Novo pedido #' + order.id + ' - ' + STORE_NAME + '*',
                    '',
                    '*Cliente:* ' + payload.customer_name,
                    '*Telefone:* ' + payload.customer_phone,
                    '*Endereço:* ' + order.address,
                    '',
                    '*Itens:*',
                    itemLines.join('\n'),
                    '',
                    '*Subtotal:* ' + money(order.subtotal),
                    order.discount > 0 ? '*Desconto' + (order.coupon_code ? ' (' + order.coupon_code + ')' : '') + ':* -' + money(order.discount) : null,
                    '*Taxa de entrega:* ' + money(order.delivery_fee),
                    '*Total:* ' + money(order.total),
                    '',
                    '*Pagamento:* ' + pay.method_label + ' — ' + pay.status_label + (pay.is_prepaid ? '' : ' (na entrega)'),
                    pay.card ? '*Cartão:* ' + pay.card : null,
                    pay.needs_change && pay.change_for ? '*Troco para:* ' + money(pay.change_for) : null,
                    payload.notes ? '*Observações:* ' + payload.notes : null,
                    '',
                    '*Acompanhe seu pedido:* ' + order.tracking_url
                ].filter((line) => line !== null);

                const url = 'https://wa.me/' + WHATSAPP + '?text=' + encodeURIComponent(lines.join('\n'));

                try {
                    localStorage.setItem(KEY_CUSTOMER, JSON.stringify({
                        name: payload.customer_name,
                        phone: payload.customer_phone,
                        street: payload.street,
                        number: payload.number,
                        neighborhood: payload.neighborhood,
                        complement: payload.complement
                    }));
                } catch (e) { /* ignora */ }

                // Limpa tudo, inclusive os dados do cartão digitados
                ['card_number', 'card_name', 'card_expiry', 'card_cvv', 'change'].forEach((n) => { form.elements[n].value = ''; });
                idemKey = null;
                clearCoupon();
                cart = {};
                renderedIds = new Set();
                renderAll();
                closeCart();
                toast('Pedido #' + order.id + ' registrado com sucesso!', 'success');

                if (waWindow) {
                    waWindow.location.href = url;
                    window.location.href = order.tracking_url;
                } else {
                    window.location.href = url;
                }
            } catch (err) {
                if (waWindow) waWindow.close();
                toast(err.message || 'Erro ao enviar o pedido.', 'error');
                refreshStoreStatus();               // a loja pode ter fechado nesse meio tempo
                if (couponCode) requestQuote();     // confere se o cupom continua válido
                       } finally {
                sending = false;

                btn.classList.remove(
                    'opacity-70',
                    'is-processing'
                );

                btn.removeAttribute('aria-busy');
                btn.innerHTML = originalLabel;

                updateCheckoutButtons();
            }
        });

        // ===== INICIALIZAÇÃO =====
        if (couponCode) $('#coupon-input').value = couponCode;
        syncPayment();
        goStep('cart');
        renderAll();
        applyStoreState();
    })();
    </script>
</body>
</html>