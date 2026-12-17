@props(['filters', 'seriesCounts', 'isFiltered' => false])

@php
    use App\Enums\ColorCollection;
    use App\Http\Controllers\ColorCatalogController;

    $field = 'w-full rounded-lg border border-brand-100 bg-white px-3 py-2 text-sm text-brand-900';
@endphp

{{--
    The Colorfull deck carries no family, warmth or brightness — Vitex does not
    publish them — so it filters by its own series and by code instead.

    A plain GET form, like its Global sibling: it registers no route and posts
    nothing. The #vitex fragment lands the reloaded page back on the results.
--}}
<form method="GET" action="{{ route('colors') }}#vitex" {{ $attributes->merge(['class' => 'rounded-xl border border-brand-100 bg-white p-4 shadow-sm']) }}>
    {{-- Without this the form would bounce the visitor back to the Global deck. --}}
    <input type="hidden" name="palette" value="{{ ColorCollection::VitexColorfull->value }}">

    <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-end">
        <div>
            <label for="colorfull-q" class="mb-1 block text-sm font-medium text-brand-900">Търсене по код или име</label>
            <input type="search"
                   id="colorfull-q"
                   name="q"
                   value="{{ $filters['q'] }}"
                   maxlength="40"
                   placeholder="напр. CL 11 или 900-10 Y"
                   class="{{ $field }}">
        </div>

        <div>
            <label for="colorfull-series" class="mb-1 block text-sm font-medium text-brand-900">Серия</label>
            <select id="colorfull-series" name="series" class="{{ $field }} sm:w-44">
                <option value="">Всички</option>
                @foreach (ColorCatalogController::SERIES as $key => $label)
                    @if ($count = (int) $seriesCounts->get($key, 0))
                        <option value="{{ $key }}" @selected($filters['series'] === $key)>
                            {{ $label }} ({{ $count }})
                        </option>
                    @endif
                @endforeach
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit"
                    class="rounded-lg bg-brand-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                Филтрирай
            </button>
            @if ($isFiltered)
                <a href="{{ route('colors', ['palette' => ColorCollection::VitexColorfull->value]) }}"
                   class="rounded-lg border border-brand-100 px-4 py-2 text-sm font-medium text-brand-900 transition hover:bg-brand-50">
                    Нулирай
                </a>
            @endif
        </div>
    </div>
</form>
