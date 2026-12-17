@php
    // Brand social profiles, managed on the settings page. These are RATO's
    // own accounts — the footer credits RATO only.
    $socials = collect([
        ['url' => setting('instagram_url'), 'label' => 'Instagram', 'icon' => 'instagram'],
        ['url' => setting('facebook_url'), 'label' => 'Facebook', 'icon' => 'facebook'],
        ['url' => setting('tiktok_url'), 'label' => 'TikTok', 'icon' => 'tiktok'],
        ['url' => setting('viber_url'), 'label' => 'Viber', 'icon' => 'viber'],
    ])->filter(fn ($item) => filled($item['url']));

    $business = business();
    $phone = $business->phone();
    $email = $business->email();
    $address = $business->addressLine();
    // Same source as the openingHoursSpecification handed to Google, so the
    // two can never disagree.
    $workingHours = $business->formattedHours();
@endphp

<footer class="mt-16 border-t border-brand-100 bg-brand-900 text-white">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-3">
        <div>
            @if (\App\Support\Brand::has(\App\Support\Brand::FULL))
                {{--
                    The logo is multi-colour and includes a dark green close to
                    the footer background, so it needs a light backing rather
                    than being inverted to a white silhouette — that would throw
                    away the amber and the greens.
                --}}
                <span class="inline-flex rounded-xl bg-white px-4 py-3">
                    <x-ui.logo class="h-14 w-auto" />
                </span>
            @else
                <p class="text-lg font-bold">{{ setting('site_name', 'РАТО') }}</p>
            @endif
            <p class="mt-3 text-sm leading-relaxed text-brand-300">
                {{ setting('tagline', 'Строителни материали и тониране на бои на място.') }}
            </p>

            @if ($socials->isNotEmpty())
                <ul class="mt-5 flex items-center gap-3">
                    @foreach ($socials as $social)
                        <li>
                            <a href="{{ $social['url'] }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="flex h-10 w-10 items-center justify-center rounded-lg bg-white/10 transition hover:bg-white/20"
                               title="{{ $social['label'] }}">
                                <span class="sr-only">{{ $social['label'] }}</span>
                                <x-ui.platform-icon :icon="$social['icon']" class="h-5 w-5" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-brand-300">Контакти</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @if ($phone)
                    <li><a href="tel:{{ $business->phoneForLinks() }}" class="hover:underline">{{ $phone }}</a></li>
                @endif
                @if ($email)
                    <li><a href="mailto:{{ $email }}" class="hover:underline">{{ $email }}</a></li>
                @endif
                @if ($address)
                    <li class="text-brand-300">{{ $address }}</li>
                @endif
            </ul>

            @if ($workingHours !== [])
                <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-brand-300">Работно време</h2>
                <ul class="mt-2 space-y-1 text-sm text-brand-300">
                    @foreach ($workingHours as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
                @if ($note = $business->hoursNote())
                    <p class="mt-2 text-sm text-brand-300/80">{{ $note }}</p>
                @endif
            @endif

            {{-- Composed from the delivery threshold; hidden when it is unset. --}}
            @if ($delivery = $business->deliveryNote())
                <p class="mt-6 text-sm font-medium text-accent-500">{{ $delivery }}</p>
            @endif
        </div>

        <div>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-brand-300">Навигация</h2>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="{{ route('home') }}" class="hover:underline">Начало</a></li>
                <li><a href="{{ route('colors') }}" class="hover:underline">Цветове</a></li>
                <li><a href="{{ route('offers') }}" class="hover:underline">Продукти</a></li>
                <li><a href="{{ route('order') }}" class="hover:underline">Поръчай</a></li>
                <li><a href="{{ route('contact') }}" class="hover:underline">Контакти</a></li>
            </ul>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-6xl flex-wrap gap-x-4 gap-y-1 px-4 py-5 text-xs text-brand-300 sm:px-6">
            <span>© {{ now()->year }} {{ setting('site_name', 'РАТО') }}. Всички права запазени.</span>
            {{-- Trader identity, the same values handed to search engines. Blank until entered. --}}
            @php
                $legal = array_filter([
                    $business->legalName(),
                    $business->companyId() ? 'ЕИК '.$business->companyId() : null,
                    $business->vatNumber() ? 'ДДС № '.$business->vatNumber() : null,
                ]);
            @endphp
            @if ($legal !== [])
                <span>{{ implode(' · ', $legal) }}</span>
            @endif

            <span class="sm:ml-auto">
                Made by
                <a href="https://badcatlabs.com" target="_blank" rel="noopener noreferrer"
                   class="font-medium text-white hover:underline">BadCat Labs</a>
            </span>
        </div>
    </div>
</footer>
