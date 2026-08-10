@props([
    'href' => null,
    'variant' => 'primary',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg px-5 py-3 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2';

    $variants = [
        'primary' => 'bg-brand-900 text-white hover:bg-brand-700',
        'accent' => 'bg-accent-500 text-brand-900 hover:bg-accent-700 hover:text-white',
        'outline' => 'border border-brand-900/20 bg-white text-brand-900 hover:border-brand-900 hover:bg-brand-50',
        'ghost' => 'bg-white/10 text-white hover:bg-white/20',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
