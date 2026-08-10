@props([
    'eyebrow' => null,
    'title',
    'lead' => null,
    'level' => 'h2',
])

<div {{ $attributes->merge(['class' => 'max-w-2xl']) }}>
    @if ($eyebrow)
        <p class="text-sm font-semibold uppercase tracking-wide text-brand-700">{{ $eyebrow }}</p>
    @endif

    <{{ $level }} class="mt-2 text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">{{ $title }}</{{ $level }}>

    @if ($lead)
        <p class="mt-3 text-base leading-relaxed text-brand-900/70">{{ $lead }}</p>
    @endif
</div>
