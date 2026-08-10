@php
    use App\Enums\ColorFamily;
@endphp

<x-layouts.public
    title="Цветове"
    description="Vitex Global Collection в PATO — над 1300 нюанса, които тонираме на място. Търсете по код, име или семейство."
    :canonical="$canonical"
    :robots="$robots"
    :schemas="$schemas ?? []">

    <section class="border-b border-brand-100 bg-brand-50">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h1 class="text-3xl font-bold tracking-tight text-brand-900 sm:text-4xl">Цветове</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-900/75">
                Работим с <strong>Vitex Global Collection</strong> — над 1300 нюанса, които тонираме
                на място. Изберете цвят, запишете си кода и ни пишете.
            </p>
            <p class="mt-4 max-w-2xl rounded-lg border border-accent-500/30 bg-accent-100/60 px-4 py-3 text-sm text-brand-900/80">
                Цветовете на екрана са ориентировъчни — всеки монитор ги показва различно.
                Преди да поръчате, сверете с ветрилото в магазина.
            </p>
        </div>
    </section>

    {{-- PATO's own curated shades. Never paginated, never filtered. --}}
    @if ($curated->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <x-ui.section-heading
                eyebrow="Подбрани от нас"
                title="Нашите нюанси"
                lead="Най-често търсените цветове, които държим готови." />

            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($curated as $color)
                    <x-ui.color-card :color="$color" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- The imported Vitex deck. --}}
    <section id="vitex" class="border-t border-brand-100 bg-brand-50/60">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <x-ui.section-heading
                eyebrow="Пълен каталог"
                title="Vitex Global Collection"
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

            <x-ui.color-filter-bar :filters="$filters" :is-filtered="$isFiltered" class="mt-8" />

            @if ($colors->total() > 0)
                <p class="mt-6 text-sm text-brand-900/70">
                    Намерени: <strong>{{ $colors->total() }}</strong>
                    {{ $colors->total() === 1 ? 'цвят' : 'цвята' }}
                    @if ($filters['family'])
                        · семейство {{ $filters['family']->label() }}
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
                Запишете кода на нюанса и нужното количество, след което ни пишете в удобен за вас канал.
            </p>
            <div class="mt-5">
                <x-ui.button :href="route('order')" variant="accent">Към поръчка</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
