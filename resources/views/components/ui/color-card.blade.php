@props(['color'])

{{--
    A colour swatch. Uses the uploaded sample photo when there is one, and
    otherwise paints the tile straight from hex_code, so the catalogue looks
    complete without any image files.
--}}
<article class="group overflow-hidden rounded-xl border border-brand-100 bg-white shadow-sm transition hover:shadow-md">
    @if ($color->image)
        <img src="{{ asset('storage/'.$color->image) }}"
             alt="Мостра на цвят {{ $color->name }}"
             loading="lazy"
             class="aspect-4/3 w-full object-cover">
    @else
        <div class="aspect-4/3 w-full border-b border-brand-100"
             style="background-color: {{ $color->hex_code ?? '#E5E7EB' }}"
             role="img"
             aria-label="Мостра на цвят {{ $color->name }}"></div>
    @endif

    <div class="space-y-2 p-4">
        <div class="flex items-start justify-between gap-2">
            <h3 class="font-semibold text-brand-900">
                <a href="{{ route('color', $color) }}" class="hover:underline">{{ $color->name }}</a>
            </h3>
            @if ($color->hex_code)
                <span class="shrink-0 font-mono text-xs uppercase text-brand-900/50">{{ $color->hex_code }}</span>
            @endif
        </div>

        @if ($color->description)
            <p class="text-sm leading-relaxed text-brand-900/70">{{ $color->description }}</p>
        @endif

        @php
            $availability = $color->availability_status;
            $badgeClass = match ($availability?->value) {
                'in_stock' => 'bg-brand-100 text-brand-900',
                'made_to_order' => 'bg-accent-100 text-accent-700',
                default => 'bg-red-50 text-red-700',
            };
        @endphp

        @if ($availability)
            <div class="pt-1">
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium {{ $badgeClass }}">
                    {{ $availability->label() }}
                </span>
                <p class="mt-2 text-xs text-brand-900/60">{{ $availability->publicNote() }}</p>
            </div>
        @endif
    </div>
</article>
