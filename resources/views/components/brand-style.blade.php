@php
    $brand = \App\Models\StoreSetting::current();
    $shades = \App\Support\ColorPalette::shades($brand->primary_color);
    $on = \App\Support\ColorPalette::onColor($brand->primary_color);
@endphp
<style>
    :root {
        @foreach ($shades as $shade => $hex)
            --color-brand-{{ $shade }}: {{ $hex }};
            --color-orange-{{ $shade }}: {{ $hex }};
        @endforeach
        --color-brand-on: {{ $on }};
        --color-brand-secondary: {{ $brand->secondary_color }};
        --brand-secondary: {{ $brand->secondary_color }};
    }
</style>
