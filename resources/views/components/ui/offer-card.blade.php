@props(['product', 'anchor' => false])

{{-- With an anchor, /offers#{slug} deep-links to the card; llms.txt and the ItemList cite it. --}}
<article @if ($anchor) id="{{ $product->slug }}" @endif
         class="flex scroll-mt-24 flex-col overflow-hidden rounded-xl border border-brand-100 bg-white shadow-sm transition hover:shadow-md">
    @if ($product->image)
        <img src="{{ asset('storage/'.$product->image) }}"
             alt="{{ $product->name }}"
             loading="lazy"
             class="aspect-16/9 w-full object-cover">
    @else
        {{-- Brand-coloured placeholder so the grid stays even without photos. --}}
        <div class="flex aspect-16/9 w-full items-center justify-center bg-brand-50 text-brand-300" aria-hidden="true">
            <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9.53 16.122a3 3 0 0 0-5.78 1.128 2.25 2.25 0 0 1-2.4 2.245 4.5 4.5 0 0 0 8.4-3.373ZM15.75 8.25l3.09-3.09a2.25 2.25 0 0 1 3.18 3.18l-9.6 9.6-4.5-4.5 9.6-9.6" />
            </svg>
        </div>
    @endif

    <div class="flex flex-1 flex-col gap-3 p-5">
        <h3 class="text-lg font-semibold text-brand-900">{{ $product->name }}</h3>

        @if ($product->description)
            <p class="text-sm leading-relaxed text-brand-900/70">{{ $product->description }}</p>
        @endif

        @php($palettes = $product->tintPalettes())

        @if ($palettes->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="text-brand-900/60">Тонира се в:</span>
                @foreach ($palettes as $palette)
                    <a href="{{ $palette->url() }}"
                       @unless ($palette->isBrowsableHere()) target="_blank" rel="noopener noreferrer" @endunless
                       class="rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-semibold text-brand-900 transition hover:bg-accent-500/30">
                        {{ $palette->shortLabel() }}
                    </a>
                @endforeach
            </div>
        @endif

        <dl class="mt-auto space-y-1 pt-2 text-sm">
            @if ($product->starting_price !== null)
                <div class="flex items-baseline gap-2">
                    <dt class="text-brand-900/60">Цена:</dt>
                    <dd class="font-semibold text-brand-900">
                        от {{ number_format((float) $product->starting_price, 2, ',', ' ') }} €
                    </dd>
                </div>
            @endif

            @if ($product->estimated_time)
                <div class="flex items-baseline gap-2">
                    <dt class="text-brand-900/60">Срок:</dt>
                    <dd class="text-brand-900">{{ $product->estimated_time }}</dd>
                </div>
            @endif
        </dl>

        <x-ui.button :href="route('order')" variant="outline" class="mt-3 w-full">
            Поръчай този продукт
        </x-ui.button>
    </div>
</article>
