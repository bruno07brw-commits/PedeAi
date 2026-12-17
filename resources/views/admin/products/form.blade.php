@php
    $editing = isset($product);
@endphp

<form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
    enctype="multipart/form-data" class="product-form">
    @csrf

    @if ($editing)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="pf-errors" role="alert">
            <strong>Confira os campos abaixo:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="pf-layout">

        <div class="pf-column">

            <section class="pf-panel">

                <div class="pf-panel-heading">
                    <h2>Informações do produto</h2>
                    <p>Preencha os dados exibidos no cardápio.</p>
                </div>

                <div class="pf-field">
                    <label for="name">Nome do produto *</label>

                    <input id="name" name="name" type="text" maxlength="120"
                        value="{{ old('name', $product->name ?? '') }}" placeholder="Ex.: X-Burger artesanal" required>
                </div>

                <div class="pf-field">
                    <label for="description">Descrição</label>

                    <textarea id="description" name="description" rows="5" maxlength="1000"
                        placeholder="Descreva os ingredientes e características do produto...">{{ old('description', $product->description ?? '') }}</textarea>
                </div>

                <div class="pf-field">
                    <label for="category_id">Categoria *</label>

                    <select id="category_id" name="category_id" required>

                        <option value="">Selecione uma categoria</option>

                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id ?? '') == $category->id)>
                                {{ $category->name }}

                                {{ !$category->is_active ? '(Desativada)' : '' }}
                            </option>
                        @endforeach

                    </select>

                    <a href="{{ route('admin.categories.index') }}">
                        Gerenciar categorias
                    </a>
                </div>

                <div class="pf-field">
                    <label for="price">Preço de venda *</label>

                    <div class="pf-price">
                        <span>R$</span>

                        <input id="price" name="price" type="number" step="0.01" min="0.01" max="99999.99"
                            value="{{ old('price', $product->price ?? '') }}" placeholder="0,00" required>
                    </div>
                </div>

            </section>

            <section class="pf-panel">

                <div class="pf-panel-heading">
                    <h2>Disponibilidade</h2>
                    <p>Controle a disponibilidade no cardápio.</p>
                </div>

                <input type="hidden" name="is_available" value="0">

                <label class="pf-switch">

                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available ?? true))>

                    <span>
                        <strong>Produto disponível</strong>
                        <small>Permitir que clientes comprem este produto.</small>
                    </span>

                </label>

            </section>

        </div>

        <div class="pf-column">

            <section class="pf-panel">

                <div class="pf-panel-heading">
                    <h2>Fotografia do produto</h2>
                    <p>Utilize uma imagem de boa qualidade.</p>
                </div>

                <div class="pf-image-preview">

                    <img id="product-image-preview"
                        @if ($editing && $product->image_url) src="{{ $product->image_url }}"
                        @else
                            hidden @endif
                        alt="Fotografia do produto">

                    <div id="product-image-placeholder" @if ($editing && $product->image_url) hidden @endif>
                        <x-icon name="package" />

                        <strong>Fotografia do produto</strong>

                        <small>Nenhuma imagem selecionada</small>
                    </div>

                </div>

                <div class="pf-field">

                    <label for="product-upload">Selecionar fotografia</label>

                    <input id="product-upload" name="image" type="file" accept="image/jpeg,image/png,image/webp">

                    <small>JPG, PNG ou WebP. Até 4 MB.</small>

                </div>

                @if ($editing && $product->image_url)
                    <label class="pf-remove-image">

                        <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image', false))>

                        Remover fotografia atual

                    </label>
                @endif

            </section>

        </div>

    </div>

    <div class="pf-actions">

        <a href="{{ route('admin.products.index') }}" class="pf-button pf-secondary">
            Cancelar
        </a>

        <button type="submit" class="pf-button pf-primary">

            <x-icon name="check" />

            {{ $editing ? 'Salvar alterações' : 'Cadastrar produto' }}

        </button>

    </div>

</form>
