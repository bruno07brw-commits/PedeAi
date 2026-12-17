@props(['status'])

@php
    $classes = match ($status->color()) {
        'yellow' => 'bg-yellow-100 text-yellow-800',
        'green' => 'bg-green-100 text-green-800',
        'red' => 'bg-red-100 text-red-800',
        'indigo' => 'bg-indigo-100 text-indigo-800',
        default => 'bg-gray-200 text-gray-700',
    };
@endphp

<span
    {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-3 py-1 text-xs font-bold ' . $classes]) }}>
    {{ $status->label() }}
</span>
