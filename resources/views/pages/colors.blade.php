@php
    use App\Enums\ColorCollection;
    use App\Enums\ColorFamily;

    $city = business()->locality();
    $inCity = $city ? ' в '.$city : '';
    // Paginated pages each canonicalise to themselves, so each needs its own title.
    $pageSuffix = $colors->currentPage() > 1 ? ' — страница '.$colors->currentPage() : '';

    $isGlobal = $palette === ColorCollection::VitexGlobal;

    $paletteTitle = $isGlobal
        ? 'Цветове Vitex за тониране'.$inCity
        : $palette->shortLabel().' — цветове за тониране'.$inCity;

    $paletteDescription = $isGlobal
        ? 'Над 1300 нюанса от Vitex Global Collection, които РАТО тонира на място'.$inCity
            .'. Търсете по код, име или семейство и ни изпратете кода.'
        : 'Близо 700 нюанса от Vitex Colorfull Collection, които РАТО тонира на място'.$inCity
            .'. Търсете по код или серия и ни изпратете кода.';
@endphp

<x-layouts.public
    :title="$paletteTitle.$pageSuffix"
    :description="$paletteDescription"
    page-type="CollectionPage"
    :canonical="$canonical"
    :robots="$robots"
    :schemas="$schemas ?? []">

    <section class="border-b border-brand-100 bg-brand-50">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h1 class="text-3xl font-bold tracking-tight text-brand-900 sm:text-4xl">Цветове</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-900/75">
                Работим с двете палитри на Vitex — <strong>Global Collection</strong> и
                <strong>Colorfull Collection</strong>, над 2000 нюанса общо. Изберете цвят,
                запишете си кода и ни пишете.
            </p>

            {{-- Palette switch: two plain links, so each palette has its own URL. --}}
            <nav aria-label="Палитри" class="mt-6 flex flex-wrap gap-2">
                @foreach (ColorCollection::palettes() as $case)
                    <a href="{{ $case === ColorCollection::VitexGlobal ? route('colors') : route('colors', ['palette' => $case->value]) }}"
                       @class([
                           'rounded-full border px-4 py-2 text-sm font-semibold transition',
                           'border-brand-900 bg-brand-900 text-white' => $case === $palette,
                           'border-brand-300 bg-white text-brand-900 hover:bg-brand-100' => $case !== $palette,
                       ])
                       @if ($case === $palette) aria-current="page" @endif>
                        {{ $case->shortLabel() }}
                    </a>
                @endforeach
            </nav>
            <p class="mt-4 max-w-2xl rounded-lg border border-accent-500/30 bg-accent-100/60 px-4 py-3 text-sm text-brand-900/80">
                Цветовете на екрана са ориентировъчни — всеки монитор ги показва различно.
                Преди да поръчате, сверете с ветрилото в магазина.
            </p>
        </div>
    </section>

    {{-- The imported Vitex deck. scroll-mt clears the sticky header when the
         filter form lands the reader back here. --}}
    <section id="vitex" class="scroll-mt-20 border-t border-brand-100 bg-brand-50/60">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <x-ui.section-heading
                eyebrow="Пълен каталог"
                :title="$palette->label()"
                lead="Тонира се на място — готово до 15 минути в магазина." />

            @if ($familyCounts->isNotEmpty() && ! $isFiltered)
                <div class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach (ColorFamily::ordered() as $family)
                        @if ($count = (int) $familyCounts->get($family->value, 0))
                            <x-ui.family-tile :family="$family" :count="$count" />
                        @endif
                    @endforeach
                </div>
            @endif

            @if ($isGlobal)
                <x-ui.color-filter-bar :filters="$filters" :is-filtered="$isFiltered" class="mt-8" />
            @else
                <x-ui.colorfull-filter-bar :filters="$filters"
                                           :series-counts="$seriesCounts"
                                           :is-filtered="$isFiltered"
                                           class="mt-8" />
            @endif

            @if ($colors->total() > 0)
                <p class="mt-6 text-sm text-brand-900/70">
                    Намерени: <strong>{{ $colors->total() }}</strong>
                    {{ $colors->total() === 1 ? 'цвят' : 'цвята' }}
                    @if ($filters['family'])
                        · семейство {{ $filters['family']->label() }}
                    @endif
                    @if ($filters['series'])
                        · серия {{ \App\Http\Controllers\ColorCatalogController::SERIES[$filters['series']] }}
                    @endif
                </p>

                <div class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-4 sm:gap-3 md:grid-cols-6 lg:grid-cols-8">
                    @foreach ($colors as $color)
                        <x-ui.vitex-swatch :color="$color" />
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $colors->onEachSide(1)->links() }}
                </div>
            @else
                <div class="mt-8 rounded-xl border border-brand-100 bg-white p-8 text-center">
                    <p class="text-brand-900/70">
                        @if ($isFiltered)
                            Няма цветове по тези критерии.
                        @else
                            Каталогът се подготвя. Пишете ни и ще ви изпратим актуалните нюанси.
                        @endif
                    </p>
                    @if ($isFiltered)
                        <a href="{{ route('colors') }}"
                           class="mt-4 inline-block rounded-lg border border-brand-100 px-4 py-2 text-sm font-medium text-brand-900 transition hover:bg-brand-50">
                            Нулирай филтрите
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <div class="rounded-xl border border-brand-100 bg-brand-50 p-6 sm:p-8">
            <h2 class="text-xl font-semibold text-brand-900">Намерихте своя цвят?</h2>
            <p class="mt-2 max-w-2xl text-brand-900/70">
                Запишете кода на нюанса и ни пишете по удобния за вас начин. Ако не знаете какво количество
                ви трябва, кажете ни колко квадратни метра ще боядисвате и каква е основата — ще го изчислим
                вместо вас.
            </p>
            <div class="mt-5">
                <x-ui.button :href="route('order')" variant="accent">Към поръчка</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
