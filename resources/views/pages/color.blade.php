@php
    $isVitex = $color->isImported();
    $copyText = $isVitex ? 'Vitex '.$color->code.' — '.$color->name : $color->name;
    $availability = $color->availability_status;
@endphp

<x-layouts.public
    :title="$isVitex ? $color->name.' · код '.$color->code : $color->name"
    :description="'Нюанс '.$color->name.($isVitex ? ' (код '.$color->code.')' : '').' — тонира се на място в PATO. Изпратете ни кода и количеството.'"
    :robots="$robots ?? null"
    :schemas="$schemas ?? []">

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <nav aria-label="Пътека" class="text-sm text-brand-900/60">
            <a href="{{ route('colors') }}" class="hover:underline">Цветове</a>
            <span aria-hidden="true"> / </span>
            @if ($isVitex && $color->family)
                <a href="{{ route('colors', ['family' => $color->family->value]) }}" class="hover:underline">
                    {{ $color->family->label() }}
                </a>
                <span aria-hidden="true"> / </span>
            @endif
            <span class="text-brand-900">{{ $color->name }}</span>
        </nav>

        <div class="mt-6 grid gap-8 lg:grid-cols-2">
            {{-- Swatch --}}
            <div>
                @if ($color->image)
                    <img src="{{ asset('storage/'.$color->image) }}"
                         alt="Мостра на цвят {{ $color->name }}"
                         class="aspect-square w-full rounded-2xl border border-brand-100 object-cover">
                @else
                    <div class="aspect-square w-full rounded-2xl border border-brand-100"
                         style="background-color: {{ $color->hex_code }}"
                         role="img"
                         aria-label="Мостра на цвят {{ $color->name }}"></div>
                @endif
            </div>

            {{-- Details --}}
            <div>
                @if ($isVitex)
                    <p class="text-sm font-semibold uppercase tracking-wide text-brand-700">Vitex Global Collection</p>
                @endif

                <h1 class="mt-2 text-3xl font-bold tracking-tight text-brand-900 sm:text-4xl">{{ $color->name }}</h1>

                @if ($isVitex)
                    <p class="mt-2 font-mono text-2xl text-brand-900/70">код {{ $color->code }}</p>
                @endif

                @if ($color->description)
                    <p class="mt-4 leading-relaxed text-brand-900/75">{{ $color->description }}</p>
                @endif

                @if ($availability)
                    <p class="mt-5">
                        <span class="inline-flex rounded-full bg-brand-100 px-3 py-1 text-sm font-medium text-brand-900">
                            {{ $availability->label() }}
                        </span>
                        <span class="mt-2 block text-sm text-brand-900/60">{{ $availability->publicNote() }}</span>
                    </p>
                @endif

                {{-- The point of the whole journey: copy the code, paste it into a chat. --}}
                <x-ui.copy-block :text="$copyText" class="mt-6" />

                <div class="mt-6 flex flex-wrap gap-3">
                    <x-ui.button :href="route('order', $isVitex ? ['color' => $color->code] : [])" variant="accent">
                        Поръчай този нюанс
                    </x-ui.button>
                    <x-ui.button :href="route('colors')" variant="outline">Обратно към каталога</x-ui.button>
                </div>

                <dl class="mt-8 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-brand-100 pt-6 text-sm">
                    @if ($isVitex)
                        <div>
                            <dt class="text-brand-900/60">Код</dt>
                            <dd class="mt-1 font-mono text-brand-900">{{ $color->code }}</dd>
                        </div>
                    @endif
                    @if ($color->family)
                        <div>
                            <dt class="text-brand-900/60">Семейство</dt>
                            <dd class="mt-1 text-brand-900">{{ $color->family->label() }}</dd>
                        </div>
                    @endif
                    @if ($color->warmth)
                        <div>
                            <dt class="text-brand-900/60">Топлина</dt>
                            <dd class="mt-1 text-brand-900">{{ $color->warmth->label() }}</dd>
                        </div>
                    @endif
                    @if ($color->brightness)
                        <div>
                            <dt class="text-brand-900/60">Яркост</dt>
                            <dd class="mt-1 text-brand-900">{{ $color->brightness->label() }}</dd>
                        </div>
                    @endif
                    @if ($color->hex_code)
                        <div>
                            <dt class="text-brand-900/60">HEX</dt>
                            <dd class="mt-1 font-mono uppercase text-brand-900">{{ $color->hex_code }}</dd>
                        </div>
                    @endif
                    @if ($color->rgb)
                        <div>
                            <dt class="text-brand-900/60">RGB</dt>
                            <dd class="mt-1 font-mono text-brand-900">{{ $color->rgb }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($color->is_dusty)
                    <p class="mt-4">
                        <span class="inline-flex rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-900/70">
                            Прашен нюанс
                        </span>
                    </p>
                @endif
            </div>
        </div>

        {{-- Manufacturer's suggested companions. --}}
        @if ($related->isNotEmpty())
            <section class="mt-16 border-t border-brand-100 pt-10">
                <h2 class="text-xl font-semibold text-brand-900">Комбинации</h2>
                <p class="mt-1 text-sm text-brand-900/60">Нюанси, които се съчетават добре с този.</p>

                <div class="mt-6 grid grid-cols-3 gap-2 sm:grid-cols-4 sm:gap-3 md:grid-cols-6 lg:grid-cols-8">
                    @foreach ($related as $suggestion)
                        <x-ui.vitex-swatch :color="$suggestion" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.public>
