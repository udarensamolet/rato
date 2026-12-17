@props(['color'])

{{--
    Lean catalogue tile — roughly 350 bytes rendered.

    No <img>, no availability badge, no description: at 96 tiles per page those
    would multiply into hundreds of kilobytes for no extra information. The
    availability line is stated once above the grid instead.
--}}
<a href="{{ route('color', $color) }}"
   class="group block rounded-lg border border-brand-100 bg-white p-1.5 transition hover:border-brand-300 hover:shadow-md">
    <span class="block aspect-square w-full rounded"
          style="background-color: {{ $color->hex_code }}"
          role="img"
          aria-label="Мостра на цвят {{ $color->name }}"></span>
    <span class="mt-1.5 block truncate px-0.5 font-mono text-[11px] text-brand-900/60">{{ $color->code }}</span>
    {{-- 522 Colorfull shades ship as a bare code; the blank keeps tiles the same height. --}}
    <span class="block truncate px-0.5 text-xs text-brand-900">{!! $color->hasOwnName() ? e($color->name) : '&nbsp;' !!}</span>
</a>
