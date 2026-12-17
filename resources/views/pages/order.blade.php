{{--
    Social ordering gateway.

    This page contains NO form and performs NO database write. Every action is
    an outbound link to a messaging channel configured in the admin panel.
--}}
@php
    $city = business()->locality();
@endphp

<x-layouts.public
    title="Как да поръчате бои с тониране"
    :description="'Поръчайте бои с тониране от РАТО'.($city ? ' в '.$city : '').' с едно съобщение или обаждане. Без регистрация и без онлайн плащане — потвърждаваме цена, срок и доставка.'"
    :schemas="$schemas ?? []">

    <section class="border-b border-brand-100 bg-brand-50">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h1 class="text-3xl font-bold tracking-tight text-brand-900 sm:text-4xl">Как да поръчате</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-900/75">
                Изберете платформа и ни изпратете съобщение с детайлите за поръчката.
                Не приемаме поръчки и плащания през сайта — така отговаряме по-бързо и уточняваме всичко лично.
            </p>
        </div>
    </section>

    {{-- Steps --}}
    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <h2 class="text-xl font-semibold text-brand-900">Стъпка по стъпка</h2>

        <ol class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Изберете цвят или продукт', 'Разгледайте каталога и запишете нюанса и количеството.'],
                ['Изберете платформа', 'Кликнете върху начина, който ползвате най-често.'],
                ['Изпратете детайлите', 'Нюанс или продукт, количество и град за доставка.'],
                ['Получавате потвърждение', 'РАТО потвърждава цена, срок и начин на доставка.'],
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
    </section>

    {{-- Channels --}}
    <section class="border-y border-brand-100 bg-brand-50/60">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <x-ui.section-heading
                eyebrow="Начини за поръчка"
                title="Изберете платформа"
                lead="Всички водят до един и същ екип. Изберете тази, която ползвате най-често." />

            @if ($selectedColor ?? null)
                <div class="mt-6 flex items-center gap-4 rounded-xl border border-brand-100 bg-white p-4">
                    <span class="h-12 w-12 shrink-0 rounded-lg border border-black/5"
                          style="background-color: {{ $selectedColor->hex_code }}"
                          aria-hidden="true"></span>
                    <span>
                        <span class="block text-sm text-brand-900/60">Избран нюанс</span>
                        <span class="block font-semibold text-brand-900">
                            Vitex {{ $selectedColor->code }} — {{ $selectedColor->name }}
                        </span>
                    </span>
                    <a href="{{ route('colors') }}" class="ml-auto text-sm font-medium text-brand-700 hover:underline">
                        Смени
                    </a>
                </div>
            @endif

            @if ($socialLinks->isEmpty())
                <p class="mt-8 rounded-xl border border-brand-100 bg-white p-8 text-center text-brand-900/70">
                    В момента няма активни начини за поръчка. Моля, опитайте по телефона или проверете страница
                    <a href="{{ route('contact') }}" class="font-semibold text-brand-700 underline">Контакти</a>.
                </p>
            @else
                <div class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach ($socialLinks as $link)
                        <x-ui.social-button :link="$link" :message="$orderMessage" />
                    @endforeach
                </div>

                {{-- WhatsApp and email open with the details already written in;
                     the other apps do not allow it, hence the reminder. --}}
                <p class="mt-6 max-w-2xl text-sm text-brand-900/60">
                    Напишете ни нюанса или продукта, количеството и града за доставка. Колкото повече
                    детайли посочите, толкова по-бързо ще получите точна цена — а ако не знаете
                    количеството, опишете повърхността и ние ще го изчислим.
                </p>
            @endif
        </div>
    </section>

    <x-ui.faq :entries="$faq"
              lead="Ако не намирате отговор, пишете ни по удобния за вас начин."
              class="py-14" />

    {{-- Reassurance --}}
    <section class="border-t border-brand-100 bg-white" aria-labelledby="why-us">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
            {{-- Without this the cards below read as sub-questions of the FAQ in the outline. --}}
            <h2 id="why-us" class="sr-only">Защо да поръчате от РАТО</h2>
            @php
                $assurances = [
                    ['Без предплащане', 'Плащате при получаване или в магазина.'],
                    ['Без регистрация', 'Не създаваме профили и не изискваме данни през сайта.'],
                    ['Ясен срок', 'Казваме ви кога ще е готово, преди да потвърдите.'],
                ];

                // Promised only when the owner has actually set a threshold.
                if ($freeOver = business()->freeDeliveryAmount()) {
                    $assurances[] = [
                        'Безплатна доставка',
                        'При поръчка над '.$freeOver.'. Под този праг уточняваме цената, преди да потвърдите.',
                    ];
                }

                // Both class names are written out so Tailwind's scanner sees them.
                $assuranceColumns = count($assurances) === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3';
            @endphp

            <div class="grid gap-6 sm:grid-cols-2 {{ $assuranceColumns }}">
                @foreach ($assurances as [$heading, $body])
                    <div>
                        <h3 class="font-semibold text-brand-900">{{ $heading }}</h3>
                        <p class="mt-1 text-sm text-brand-900/70">{{ $body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.public>
