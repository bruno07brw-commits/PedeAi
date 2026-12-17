@php
    $input =
        'w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm placeholder-gray-400 focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-200';
    $label = 'mb-1 block text-sm font-semibold text-gray-700';
    $card = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm';
    $hint = 'mt-1 text-xs text-gray-500';
@endphp
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Configurações - PedeAí Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-100 text-gray-800 antialiased">

    @include('admin.partials.nav')

    <main class="mx-auto max-w-4xl px-4 py-6">

        @if (session('success'))
            <div
                class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-bold">Revise os campos abaixo:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h1 class="mb-1 text-2xl font-extrabold text-gray-900">Configurações da loja</h1>
        <p class="mb-5 text-sm text-gray-500">Tudo o que você alterar aqui aparece na vitrine dos clientes na hora.</p>

        <form method="POST" action="{{ route('admin.store.settings.update') }}" enctype="multipart/form-data"
            class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Identidade --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wide text-gray-500">Identidade</h2>

                <div>
                    <label for="name" class="{{ $label }}">Nome do estabelecimento *</label>
                    <input id="name" name="name" type="text" required maxlength="80"
                        value="{{ old('name', $settings->name) }}" class="{{ $input }}">
                </div>

                <div>
                    <label for="description" class="{{ $label }}">Descrição do negócio</label>
                    <textarea id="description" name="description" rows="3" maxlength="500" class="{{ $input }}">{{ old('description', $settings->description) }}</textarea>
                    <p class="{{ $hint }}">Aparece no topo do cardápio. Até 500 caracteres.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="logo" class="{{ $label }}">Logotipo</label>
                        @if ($settings->logo_url)
                            <img src="{{ $settings->logo_url }}" alt="Logotipo atual"
                                class="mb-2 h-16 w-16 rounded-xl border border-gray-200 object-cover">
                            <label class="mb-2 flex items-center gap-2 text-xs text-gray-600">
                                <input type="checkbox" name="remove_logo" value="1"
                                    class="rounded border-gray-300"> Remover logotipo
                            </label>
                        @endif
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                            class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-900 file:px-3 file:py-2 file:text-xs file:font-bold file:text-white">
                        <p class="{{ $hint }}">JPG, PNG ou WebP, até 2 MB. Quadrado funciona melhor.</p>
                    </div>

                    <div>
                        <label for="cover" class="{{ $label }}">Imagem de capa</label>
                        @if ($settings->cover_url)
                            <img src="{{ $settings->cover_url }}" alt="Capa atual"
                                class="mb-2 h-16 w-full rounded-xl border border-gray-200 object-cover">
                            <label class="mb-2 flex items-center gap-2 text-xs text-gray-600">
                                <input type="checkbox" name="remove_cover" value="1"
                                    class="rounded border-gray-300"> Remover capa
                            </label>
                        @endif
                        <input id="cover" name="cover" type="file" accept="image/png,image/jpeg,image/webp"
                            class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-900 file:px-3 file:py-2 file:text-xs file:font-bold file:text-white">
                        <p class="{{ $hint }}">JPG, PNG ou WebP, até 4 MB. Imagem larga (ex.: 1600 x 600).</p>
                    </div>
                </div>
            </section>

            {{-- Cores --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wide text-gray-500">Cores</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="primary_color" class="{{ $label }}">Cor principal *</label>
                        <input id="primary_color" name="primary_color" type="color"
                            value="{{ old('primary_color', $settings->primary_color) }}"
                            class="h-11 w-24 cursor-pointer rounded-lg border border-gray-200 bg-white p-1">
                        <p class="{{ $hint }}">Botões, preços, destaques e menus.</p>
                    </div>
                    <div>
                        <label for="secondary_color" class="{{ $label }}">Cor secundária *</label>
                        <input id="secondary_color" name="secondary_color" type="color"
                            value="{{ old('secondary_color', $settings->secondary_color) }}"
                            class="h-11 w-24 cursor-pointer rounded-lg border border-gray-200 bg-white p-1">
                        <p class="{{ $hint }}">Segunda cor do degradê do topo.</p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold text-gray-500">Tons gerados a partir da cor principal (salvos)</p>
                    <div class="mt-2 flex overflow-hidden rounded-xl border border-gray-200">
                        @foreach ($shades as $shade => $hex)
                            <div class="h-8 flex-1" style="background: {{ $hex }}"
                                title="{{ $shade }}: {{ $hex }}"></div>
                        @endforeach
                    </div>
                    <p class="{{ $hint }}">Escolha cores com bom contraste: o texto dos botões é branco.</p>
                </div>
            </section>

            {{-- Contato --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wide text-gray-500">Contato e redes sociais</h2>

                <div>
                    <label for="address" class="{{ $label }}">Endereço</label>
                    <input id="address" name="address" type="text" maxlength="200"
                        value="{{ old('address', $settings->address) }}" class="{{ $input }}">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="phone" class="{{ $label }}">Telefone</label>
                        <input id="phone" name="phone" type="tel"
                            value="{{ old('phone', $settings->formatted_phone) }}" placeholder="(88) 3333-4444"
                            class="{{ $input }}">
                    </div>
                    <div>
                        <label for="whatsapp" class="{{ $label }}">WhatsApp (recebe os pedidos)</label>
                        <input id="whatsapp" name="whatsapp" type="tel"
                            value="{{ old('whatsapp', $settings->whatsapp ? preg_replace('/^55/', '', $settings->whatsapp) : '') }}"
                            placeholder="(88) 99999-9999" class="{{ $input }}">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="instagram_url" class="{{ $label }}">Instagram</label>
                        <input id="instagram_url" name="instagram_url" type="url" maxlength="200"
                            value="{{ old('instagram_url', $settings->instagram_url) }}"
                            placeholder="https://instagram.com/..." class="{{ $input }}">
                    </div>
                    <div>
                        <label for="facebook_url" class="{{ $label }}">Facebook</label>
                        <input id="facebook_url" name="facebook_url" type="url" maxlength="200"
                            value="{{ old('facebook_url', $settings->facebook_url) }}"
                            placeholder="https://facebook.com/..." class="{{ $input }}">
                    </div>
                    <div>
                        <label for="tiktok_url" class="{{ $label }}">TikTok</label>
                        <input id="tiktok_url" name="tiktok_url" type="url" maxlength="200"
                            value="{{ old('tiktok_url', $settings->tiktok_url) }}"
                            placeholder="https://tiktok.com/@..." class="{{ $input }}">
                    </div>
                </div>
                <p class="{{ $hint }}">Cole o link completo, começando com https://.</p>
            </section>

            {{-- Operação --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wide text-gray-500">Entrega e pedidos</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="delivery_fee" class="{{ $label }}">Taxa de entrega (R$) *</label>
                        <input id="delivery_fee" name="delivery_fee" type="number" step="0.01" min="0"
                            max="200" required value="{{ old('delivery_fee', $settings->delivery_fee) }}"
                            class="{{ $input }}">
                    </div>
                    <div>
                        <label for="min_order" class="{{ $label }}">Pedido mínimo (R$) *</label>
                        <input id="min_order" name="min_order" type="number" step="0.01" min="0"
                            max="1000" required value="{{ old('min_order', $settings->min_order) }}"
                            class="{{ $input }}">
                        <p class="{{ $hint }}">Use 0 para não ter mínimo. Vale sobre o subtotal, antes do
                            cupom.</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="eta_min" class="{{ $label }}">Tempo mínimo (min) *</label>
                        <input id="eta_min" name="eta_min" type="number" min="5" max="240" required
                            value="{{ old('eta_min', $settings->eta_min) }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="eta_max" class="{{ $label }}">Tempo máximo (min) *</label>
                        <input id="eta_max" name="eta_max" type="number" min="5" max="300" required
                            value="{{ old('eta_max', $settings->eta_max) }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="timezone" class="{{ $label }}">Fuso horário *</label>
                        <select id="timezone" name="timezone" required class="{{ $input }}">
                            @foreach ($timezones as $value => $name)
                                <option value="{{ $value }}" @selected(old('timezone', $settings->timezone) === $value)>{{ $name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit"
                    class="rounded-xl bg-orange-600 px-6 py-3 text-sm font-bold text-white transition hover:bg-orange-700 active:scale-95">
                    Salvar configurações
                </button>
            </div>
        </form>
    </main>
</body>

</html>
