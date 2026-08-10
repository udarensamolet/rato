@php
    $business = business();
    $city = $business->locality();
    // The city is the strongest local-search signal on the page, but it is only
    // ever shown once the owner has entered a real one.
    $inCity = $city ? ' в '.$city : '';
@endphp

<x-layouts.public
    :title="null"
    :description="setting('seo_description', 'PATO предлага строителни материали и тониране на бои на място. Изберете цвят и ни пишете в удобен за вас канал.')">

    {{-- Hero --}}
    <section class="border-b border-brand-100 bg-brand-50">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:items-center lg:py-24">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-brand-700">
                    {{ setting('tagline', 'Строителни материали и тониране на бои на място') }}
                </p>

                <h1 class="mt-3 text-3xl font-bold leading-tight tracking-tight text-brand-900 sm:text-4xl lg:text-5xl">
                    Тониране на бои{{ $inCity }}.<br>Смесено на място, докато чакате.
                </h1>

                {{--
                    A plain, self-contained statement of what the business is and
                    does. This is the sentence an answer engine quotes, so it
                    names PATO rather than saying "we".
                --}}
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-brand-900/75">
                    PATO е магазин за строителни материали{{ $inCity }} с колорит на място: избирате нюанс от
                    каталога Vitex Global Collection и го тонираме пред вас, обикновено за под 15 минути.
                    При нас ще намерите още грундове, мазилки, лепила и всичко необходимо за ремонта.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button :href="route('order')" variant="accent">Направи поръчка</x-ui.button>
                    <x-ui.button :href="route('colors')" variant="outline">Разгледай цветовете</x-ui.button>
                </div>

                <p class="mt-5 text-sm text-brand-900/60">
                    Без онлайн плащане и без регистрация — пишете ни там, където ви е удобно.
                </p>
            </div>

            {{-- Decorative swatch stack, built from the brand palette. --}}
            <div class="grid grid-cols-2 gap-3 sm:gap-4" aria-hidden="true">
                <div class="aspect-square rounded-2xl bg-brand-900"></div>
                <div class="aspect-square rounded-2xl bg-brand-700"></div>
                <div class="aspect-square rounded-2xl bg-accent-500"></div>
                <div class="aspect-square rounded-2xl bg-brand-300"></div>
            </div>
        </div>
    </section>

    {{-- What PATO does --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <x-ui.section-heading
            eyebrow="За нас"
            title="Какво предлага PATO"
            lead="Малък склад с голям избор — и колорит, който работи всеки ден." />

        <div class="mt-10 grid gap-6 sm:grid-cols-3">
            @foreach ([
                ['Тониране на място', 'Хиляди нюанси по каталог. Смесваме точното количество, за да не остава излишна боя.'],
                ['Материали за ремонт', 'Бои, грундове, мазилки, лепила и консумативи — от една спирка.'],
                ['Съвет от практиката', 'Ще ви кажем какъв разход да очаквате и коя основа изисква грунд.'],
            ] as [$heading, $body])
                <div class="rounded-xl border border-brand-100 bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-brand-900">{{ $heading }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-brand-900/70">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Featured colours --}}
    @if ($colors->isNotEmpty())
        <section class="border-y border-brand-100 bg-brand-50/60">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <x-ui.section-heading
                        eyebrow="Цветове"
                        title="Популярни нюанси"
                        lead="Малка част от каталога. Ако не намирате вашия цвят, донесете мостра — ще я насрещнем." />

                    <a href="{{ route('colors') }}" class="text-sm font-semibold text-brand-700 hover:underline">
                        Всички цветове →
                    </a>
                </div>

                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($colors as $color)
                        <x-ui.color-card :color="$color" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Featured products --}}
    @if ($products->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <x-ui.section-heading
                    eyebrow="Продукти"
                    title="Актуални продукти и оферти"
                    lead="Цените са ориентировъчни и започват от посочената стойност." />

                <a href="{{ route('offers') }}" class="text-sm font-semibold text-brand-700 hover:underline">
                    Всички продукти →
                </a>
            </div>

            <div class="mt-10 grid gap-6 md:grid-cols-3">
                @foreach ($products as $product)
                    <x-ui.offer-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- How to order --}}
    <section class="border-t border-brand-100 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <x-ui.section-heading
                eyebrow="Как се поръчва"
                title="Три стъпки, без формуляри"
                lead="Не приемаме поръчки през сайта. Пишете ни в социалните мрежи или се обадете — така отговаряме по-бързо и уточняваме всичко на място." />

            <ol class="mt-10 grid gap-6 sm:grid-cols-3">
                @foreach ([
                    ['Изберете', 'Разгледайте цветовете и продуктите и запишете какво ви трябва.'],
                    ['Пишете ни', 'Изберете канал — Viber, WhatsApp, Messenger, Instagram, Telegram или телефон.'],
                    ['Потвърждаваме', 'Връщаме се с цена, срок и начин на получаване.'],
                ] as $index => [$heading, $body])
                    <li class="rounded-xl border border-brand-100 bg-white p-6 shadow-sm">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-900 font-bold text-white">
                            {{ $index + 1 }}
                        </span>
                        <h3 class="mt-4 font-semibold text-brand-900">{{ $heading }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-brand-900/70">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>

            <div class="mt-10">
                <x-ui.button :href="route('order')" variant="accent">Виж каналите за поръчка</x-ui.button>
            </div>
        </div>
    </section>

    {{-- Contact CTA --}}
    <section class="bg-brand-900">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-4 py-12 sm:px-6">
            <div>
                <h2 class="text-2xl font-bold text-white">Имате въпрос преди да поръчате?</h2>
                <p class="mt-2 text-brand-300">Обадете се или ни пишете — ще ви насочим към правилния продукт.</p>
            </div>

            <div class="flex flex-wrap gap-3">
                @if ($phone = setting('phone'))
                    <x-ui.button :href="'tel:'.preg_replace('/\s+/', '', $phone)" variant="accent">
                        {{ $phone }}
                    </x-ui.button>
                @endif
                <x-ui.button :href="route('contact')" variant="ghost">Контакти</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
