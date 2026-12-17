@props(['settings', 'storeStatus'])

@php
    $storeName = $settings->name;
    $deliveryFee = (float) $settings->delivery_fee;
    $minOrder = (float) $settings->min_order;
@endphp

<section class="store-hero">

    <div class="store-hero-cover">

        @if ($settings->cover_url)
            <img src="{{ $settings->cover_url }}" alt="Capa de {{ $storeName }}" class="store-cover-image"
                fetchpriority="high">
        @elseif (file_exists(public_path('images/banners/cover.webp')))
            <img src="{{ asset('images/banners/cover.webp') }}" alt="Capa do estabelecimento" class="store-cover-image"
                fetchpriority="high">
        @endif

        <div class="store-cover-overlay"></div>

        <div class="store-cover-label">
            CARDÁPIO DIGITAL
        </div>

    </div>

    <div class="store-hero-content">

        <div class="store-identity">

            <div class="store-logo">
                @if ($settings->logo_url)
                    <img src="{{ $settings->logo_url }}" alt="Logotipo de {{ $storeName }}" width="100"
                        height="100">
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l2-6h14l2 6" />
                        <path d="M3 9v3a3 3 0 006 0 3 3 0 006 0 3 3 0 006 0V9" />
                        <path d="M5 15v6h14v-6" />
                        <path d="M9 21v-5h6v5" />
                    </svg>
                @endif
            </div>

            <div class="store-identity-text">

                <span id="store-pill"
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold text-white sm:text-sm {{ $storeStatus['is_open'] ? 'bg-green-600' : 'bg-red-600' }}">

                    ●
                    {{ $storeStatus['is_open']
                        ? 'Loja aberta' . ($storeStatus['closes_at'] ? ' · até ' . $storeStatus['closes_at'] : '')
                        : 'Loja fechada' }}

                </span>

                <h1>{{ $storeName }}</h1>

                <p>
                    {{ $settings->description ?: 'Escolha seus favoritos e receba em casa.' }}
                </p>

            </div>

        </div>

        <div class="store-socials">

            @if ($settings->whatsapp)
                <a href="https://wa.me/{{ $settings->whatsapp }}" target="_blank" rel="noopener noreferrer"
                    aria-label="WhatsApp" title="WhatsApp">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 11.5a9 9 0 01-13.5 7.8L3 21l1.7-4.5A9 9 0 1121 11.5z" />
                        <path d="M8 8c0 4 4 8 8 8l1-2-3-1-1 1-3-3 1-1-1-3z" />
                    </svg>

                </a>
            @endif

            @if ($settings->instagram_url)
                <a href="{{ $settings->instagram_url }}" target="_blank" rel="noopener noreferrer"
                    aria-label="Instagram" title="Instagram">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="3" width="18" height="18" rx="5" />
                        <circle cx="12" cy="12" r="4" />
                        <circle cx="17.5" cy="6.5" r="0.8" />
                    </svg>

                </a>
            @endif

            @if ($settings->facebook_url)
                <a href="{{ $settings->facebook_url }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"
                    title="Facebook">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 3h-3a5 5 0 00-5 5v4H7v4h3v5h4v-5h3l1-4h-4V8a1 1 0 011-1h3z" />
                    </svg>

                </a>
            @endif

            @if ($settings->tiktok_url)
                <a href="{{ $settings->tiktok_url }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok"
                    title="TikTok">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 3v13a5 5 0 11-5-5" />
                        <path d="M14 3c0 4 3 6 6 6" />
                    </svg>

                </a>
            @endif

        </div>

        <div class="store-info-grid">

            <div class="store-info-item">
                <div class="store-info-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                </div>
                <div>
                    <span>Prazo de entrega</span>
                    <strong>Entrega em {{ $settings->eta_label }}</strong>
                </div>
            </div>

            <div class="store-info-item">
                <div class="store-info-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="13" height="12" rx="2" />
                        <path d="M15 9h4l3 4v4h-7" />
                        <circle cx="7" cy="18" r="2" />
                        <circle cx="18" cy="18" r="2" />
                    </svg>
                </div>
                <div>
                    <span>Taxa de entrega</span>
                    <strong>
                        {{ $deliveryFee > 0 ? 'R$ ' . number_format($deliveryFee, 2, ',', '.') : 'Grátis' }}
                    </strong>
                </div>
            </div>

            <div class="store-info-item">
                <div class="store-info-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="14" rx="3" />
                        <path d="M3 10h18M7 15h3" />
                    </svg>
                </div>
                <div>
                    <span>Pagamento</span>
                    <strong>Pix, cartão ou dinheiro</strong>
                </div>
            </div>

            <div class="store-info-item">
                <div class="store-info-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 7h14l2 14H3L5 7z" />
                        <path d="M9 9V6a3 3 0 016 0v3" />
                    </svg>
                </div>
                <div>
                    <span>Valor mínimo</span>
                    <strong>
                        {{ $minOrder > 0 ? 'Pedido mínimo R$ ' . number_format($minOrder, 2, ',', '.') : 'Sem pedido mínimo' }}
                    </strong>
                </div>
            </div>

        </div>

    </div>

</section>
