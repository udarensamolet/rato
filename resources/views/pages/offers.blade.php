@php
    use App\Enums\TintPalette;

    $city = business()->locality();
    $inCity = $city ? ' в '.$city : '';
@endphp

{{--
    Products, grouped by where they are used.

    There is no cart: every card links out to /order. A product filed under
    both categories appears in both sections, so grids render per section.
--}}
<x-layouts.public
    :title="'Бои и грундове Vitex'.$inCity"
    :description="'Интериорни и фасадни бои и грундове Vitex от РАТО'.$inCity.'. Вижте кои бои тонираме на място и в кои палитри.'"
    page-type="CollectionPage"
    :schemas="$schemas ?? []">

    <section class="border-b border-brand-100 bg-brand-50">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h1 class="text-3xl font-bold tracking-tight text-brand-900 sm:text-4xl">Продукти и оферти</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-900/75">
                Бои и грундове Vitex за интериор и екстериор. Боите тонираме на място в нюанса, който изберете,
                а за грундовете ще ви кажем кой е подходящ за вашата основа.
            </p>

            @if ($sections->count() > 1)
                <nav aria-label="Категории продукти" class="mt-6 flex flex-wrap gap-2">
                    @foreach ($sections as $section)
                        <a href="#{{ $section['category']->value }}"
                           class="rounded-full border border-brand-300 bg-white px-4 py-2 text-sm font-semibold text-brand-900 transition hover:bg-brand-100">
                            {{ $section['category']->heading() }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        @if ($products->isEmpty())
            <p class="rounded-xl border border-brand-100 bg-brand-50 p-8 text-center text-brand-900/70">
                В момента няма публикувани продукти. Свържете се с нас за наличности.
            </p>
        @else
            <div class="space-y-16">
                @php
                    // A product filed under both categories renders twice; only its
                    // first card carries the anchor, so element ids stay unique.
                    $anchored = [];
                @endphp
                @foreach ($sections as $section)
                    {{-- scroll-mt clears the sticky header when a jump link lands here. --}}
                    <div id="{{ $section['category']->value }}" class="scroll-mt-24">
                        <x-ui.section-heading
                            :title="$section['category']->heading()"
                            :lead="$section['category']->lead()" />

                        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($section['products'] as $product)
                                <x-ui.offer-card :product="$product" :anchor="! in_array($product->slug, $anchored, true)" />
                                @php $anchored[] = $product->slug; @endphp
                            @endforeach
                        </div>
                    </div>
                @endforeach

                @if ($uncategorised->isNotEmpty())
                    <div id="drugi" class="scroll-mt-24">
                        {{-- With nothing categorised at all, a heading would only repeat the H1. --}}
                        @if ($sections->isNotEmpty())
                            <x-ui.section-heading title="Други продукти" />
                        @endif

                        <div @class(['grid gap-6 sm:grid-cols-2 lg:grid-cols-3', 'mt-8' => $sections->isNotEmpty()])>
                            @foreach ($uncategorised as $product)
                                <x-ui.offer-card :product="$product" :anchor="true" />
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        @if ($hasTintable)
            <div id="palitri" class="mt-16 scroll-mt-24 rounded-xl border border-brand-100 bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-xl font-semibold text-brand-900">Палитри за тониране</h2>
                <p class="mt-2 max-w-2xl text-brand-900/70">
                    Боите с отметка „Тонира се в“ смесваме на място по палитрите на Vitex.
                    Изберете нюанс, запишете кода му и ни го изпратете заедно с продукта.
                </p>

                <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                    @foreach (TintPalette::cases() as $palette)
                        @php($shadeCount = (int) $paletteCounts->get($palette->collection()->value, 0))
                        <li>
                            <a href="{{ $palette->url() }}"
                               @unless ($palette->isBrowsableHere()) target="_blank" rel="noopener noreferrer" @endunless
                               class="flex h-full flex-col rounded-lg border border-brand-100 bg-brand-50 p-5 transition hover:border-brand-300 hover:bg-brand-100">
                                <span class="font-semibold text-brand-900">{{ $palette->label() }}</span>
                                <span class="mt-1 text-sm text-brand-900/70">
                                    @if (! $palette->isBrowsableHere())
                                        Разгледайте нюансите на сайта на Vitex ↗
                                    @elseif ($shadeCount > 0)
                                        Разгледайте {{ number_format($shadeCount, 0, ',', ' ') }} нюанса тук →
                                    @else
                                        Разгледайте нюансите тук →
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-12 rounded-xl border border-brand-100 bg-brand-50 p-6 sm:p-8">
            <h2 class="text-xl font-semibold text-brand-900">Не сте сигурни какво ви трябва?</h2>
            <p class="mt-2 max-w-2xl text-brand-900/70">
                Кажете ни каква е повърхността и колко квадрата ще боядисвате — ще изчислим количеството вместо вас.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <x-ui.button :href="route('order')" variant="accent">Попитай за оферта</x-ui.button>
                <x-ui.button :href="route('colors')" variant="outline">Виж цветовете</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
