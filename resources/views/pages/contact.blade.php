@php
    $business = business();
    $phone = $business->phone();
    $email = $business->email();
    $address = $business->addressLine();
    $workingHours = $business->formattedHours();
    $deliveryNote = $business->deliveryNote();
    $mapsUrl = $business->googleBusinessUrl();
    $mapsEmbedUrl = $business->mapsEmbedUrl();
@endphp

<x-layouts.public
    :title="'Контакти'.($address ? ' — '.$address : '')"
    :description="$business->name().($address ? ': '.$address.'.' : '.').($phone ? ' Телефон '.$phone.'.' : '').' Работно време, доставка и как да стигнете до магазина.'"
    page-type="ContactPage"
    :schemas="$schemas ?? []">

    <section class="border-b border-brand-100 bg-brand-50">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h1 class="text-3xl font-bold tracking-tight text-brand-900 sm:text-4xl">Контакти</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-900/75">
                Заповядайте в магазина или ни пишете. Отговаряме в работното време, обикновено до час.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <div class="grid gap-10 lg:grid-cols-2">
            <div class="space-y-8">
                <div>
                    <h2 class="text-xl font-semibold text-brand-900">Данни за връзка</h2>
                    <dl class="mt-4 space-y-4">
                        @if ($phone)
                            <div>
                                <dt class="text-sm font-medium text-brand-900/60">Телефон</dt>
                                <dd class="mt-1">
                                    <a href="tel:{{ $business->phoneForLinks() }}"
                                       class="text-lg font-semibold text-brand-900 hover:underline">{{ $phone }}</a>
                                </dd>
                            </div>
                        @endif

                        @if ($email)
                            <div>
                                <dt class="text-sm font-medium text-brand-900/60">Имейл</dt>
                                <dd class="mt-1">
                                    <a href="mailto:{{ $email }}"
                                       class="text-lg font-semibold text-brand-900 hover:underline">{{ $email }}</a>
                                </dd>
                            </div>
                        @endif

                        @if ($address)
                            <div>
                                <dt class="text-sm font-medium text-brand-900/60">Адрес</dt>
                                <dd class="mt-1 text-brand-900">{{ $address }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($mapsUrl)
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"
                           class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-brand-700 hover:underline">
                            Виж в Google Карти →
                        </a>
                    @endif
                </div>

                @if ($workingHours !== [])
                    <div>
                        <h2 class="text-xl font-semibold text-brand-900">Работно време</h2>
                        <ul class="mt-4 space-y-1 text-brand-900/80">
                            @foreach ($workingHours as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                        @if ($note = $business->hoursNote())
                            <p class="mt-2 text-sm text-brand-900/60">{{ $note }}</p>
                        @endif
                    </div>
                @endif

                @if ($deliveryNote)
                    <div>
                        <h2 class="text-xl font-semibold text-brand-900">Доставка</h2>
                        <p class="mt-4 text-brand-900/80">{{ $deliveryNote }}</p>
                        <p class="mt-2 text-sm text-brand-900/60">
                            Може и да вземете поръчката от магазина. Пишете ни адреса и ще уточним доставката,
                            преди да потвърдите.
                        </p>
                    </div>
                @endif

                @if ($socialLinks->isNotEmpty())
                    <div>
                        <h2 class="text-xl font-semibold text-brand-900">Пишете ни</h2>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            @foreach ($socialLinks as $link)
                                <x-ui.social-button :link="$link" />
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="space-y-6">
                @if ($mapsEmbedUrl)
                    <div class="overflow-hidden rounded-xl border border-brand-100">
                        <iframe src="{{ $mapsEmbedUrl }}"
                                title="Карта до РАТО"
                                width="100%"
                                height="380"
                                style="border:0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                @endif

                <div id="faq-cta" class="rounded-xl border border-brand-100 bg-brand-50 p-6 sm:p-8">
                    <h2 class="text-xl font-semibold text-brand-900">Готови сте да поръчате?</h2>
                    <p class="mt-2 text-brand-900/70">
                        Изберете начин за връзка и ни изпратете цвета, количеството и града за доставка.
                    </p>
                    <div class="mt-5">
                        <x-ui.button :href="route('order')" variant="accent">Към поръчка</x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-ui.faq :entries="$faq" class="border-t border-brand-100 py-14" />
</x-layouts.public>
