@props(['filters', 'isFiltered' => false])

@php
    use App\Enums\ColorBrightness;
    use App\Enums\ColorFamily;
    use App\Enums\ColorWarmth;

    // Open the secondary panel when one of its facets is already in use, so a
    // shared link shows the reader why the results are narrowed.
    $advancedOpen = $filters['warmth'] || $filters['brightness'] || $filters['dusty'];

    $field = 'w-full rounded-lg border border-brand-100 bg-white px-3 py-2 text-sm text-brand-900';
@endphp

{{--
    A plain GET form. Submitting it navigates; it registers no route and posts
    nothing, so the "every public route is GET" rule holds.

    <details> is the disclosure widget here on purpose — it needs zero
    JavaScript and avoids adding a third Alpine component to the project.
--}}
{{-- The #vitex fragment survives GET submission, so the reloaded page lands on
     the results instead of scrolling the reader back to the top. --}}
<form method="GET" action="{{ route('colors') }}#vitex" {{ $attributes->merge(['class' => 'rounded-xl border border-brand-100 bg-white p-4 shadow-sm']) }}>
    <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-end">
        <div>
            <label for="filter-q" class="mb-1 block text-sm font-medium text-brand-900">Търсене по код или име</label>
            <input type="search"
                   id="filter-q"
                   name="q"
                   value="{{ $filters['q'] }}"
                   maxlength="40"
                   placeholder="напр. 0741 или Vanilla"
                   class="{{ $field }}">
        </div>

        <div>
            <label for="filter-family" class="mb-1 block text-sm font-medium text-brand-900">Семейство</label>
            <select id="filter-family" name="family" class="{{ $field }} sm:w-44">
                <option value="">Всички</option>
                @foreach (ColorFamily::ordered() as $case)
                    <option value="{{ $case->value }}" @selected($filters['family'] === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit"
                    class="rounded-lg bg-brand-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                Филтрирай
            </button>
            @if ($isFiltered)
                <a href="{{ route('colors') }}"
                   class="rounded-lg border border-brand-100 px-4 py-2 text-sm font-medium text-brand-900 transition hover:bg-brand-50">
                    Нулирай
                </a>
            @endif
        </div>
    </div>

    <details class="mt-3" @if ($advancedOpen) open @endif>
        <summary class="cursor-pointer text-sm font-medium text-brand-700">Още филтри</summary>

        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <div>
                <label for="filter-warmth" class="mb-1 block text-sm font-medium text-brand-900">Топлина</label>
                <select id="filter-warmth" name="warmth" class="{{ $field }}">
                    <option value="">Всички</option>
                    @foreach (ColorWarmth::cases() as $case)
                        <option value="{{ $case->value }}" @selected($filters['warmth'] === $case)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-brightness" class="mb-1 block text-sm font-medium text-brand-900">Яркост</label>
                <select id="filter-brightness" name="brightness" class="{{ $field }}">
                    <option value="">Всички</option>
                    @foreach (ColorBrightness::cases() as $case)
                        <option value="{{ $case->value }}" @selected($filters['brightness'] === $case)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm text-brand-900">
                    <input type="checkbox" name="dusty" value="1" @checked($filters['dusty'])
                           class="h-4 w-4 rounded border-brand-100 text-brand-900">
                    Само прашни нюанси
                </label>
            </div>
        </div>
    </details>
</form>
