@php
    $links = [
        ['route' => 'home', 'label' => 'Начало'],
        ['route' => 'colors', 'label' => 'Цветове'],
        ['route' => 'offers', 'label' => 'Продукти'],
        ['route' => 'order', 'label' => 'Поръчай'],
        ['route' => 'contact', 'label' => 'Контакти'],
    ];
@endphp

<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-brand-100 bg-white/95 backdrop-blur">
    <nav class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-2 sm:px-6" aria-label="Основна навигация">
        {{--
            Mark plus live text, not the full lockup. The lockup carries a
            two-line tagline that is illegible at header height, and real text
            stays crisp at any resolution and scales with the user's font size.
            The full lockup appears in the footer, where there is room for it.
        --}}
        <a href="{{ route('home') }}"
           class="flex shrink-0 items-center gap-2.5 text-xl font-bold tracking-tight text-brand-900"
           aria-label="{{ setting('site_name', 'РАТО') }} — начало">
            <x-ui.logo variant="mark" decorative class="h-10 w-auto" />
            <span>{{ setting('site_name', 'РАТО') }}</span>
        </a>

        {{-- Desktop navigation --}}
        <ul class="hidden items-center gap-1 md:flex">
            @foreach ($links as $link)
                <li>
                    <a href="{{ route($link['route']) }}"
                       @class([
                           'rounded-lg px-3 py-2 text-sm font-medium transition',
                           'bg-brand-50 text-brand-900' => request()->routeIs($link['route']),
                           'text-brand-900/70 hover:bg-brand-50 hover:text-brand-900' => ! request()->routeIs($link['route']),
                       ])
                       @if (request()->routeIs($link['route'])) aria-current="page" @endif>
                        {{ $link['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        <a href="{{ route('order') }}"
           class="hidden rounded-lg bg-accent-500 px-4 py-2 text-sm font-semibold text-brand-900 transition hover:bg-accent-700 hover:text-white md:inline-block">
            Направи поръчка
        </a>

        {{-- Mobile toggle --}}
        <button type="button"
                @click="open = ! open"
                :aria-expanded="open ? 'true' : 'false'"
                aria-controls="mobile-menu"
                class="inline-flex items-center justify-center rounded-lg border border-brand-100 p-2 text-brand-900 md:hidden">
            <span class="sr-only">Меню</span>
            <svg x-show="! open" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            </svg>
            <svg x-show="open" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </nav>

    {{-- Mobile menu --}}
    <div id="mobile-menu"
         x-show="open"
         x-cloak
         x-transition.origin.top
         class="border-t border-brand-100 md:hidden">
        <ul class="space-y-1 px-4 py-3">
            @foreach ($links as $link)
                <li>
                    <a href="{{ route($link['route']) }}"
                       @class([
                           'block rounded-lg px-3 py-2 text-base font-medium',
                           'bg-brand-50 text-brand-900' => request()->routeIs($link['route']),
                           'text-brand-900/80' => ! request()->routeIs($link['route']),
                       ])>
                        {{ $link['label'] }}
                    </a>
                </li>
            @endforeach
            <li class="pt-1">
                <a href="{{ route('order') }}"
                   class="block rounded-lg bg-accent-500 px-3 py-2 text-center text-base font-semibold text-brand-900">
                    Направи поръчка
                </a>
            </li>
        </ul>
    </div>
</header>
