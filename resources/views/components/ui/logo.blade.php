@props([
    // 'full' = version with the wordmark, 'mark' = symbol only.
    'variant' => 'full',
    // True when the site name is already rendered next to this, so the image
    // carries no information and should be hidden from screen readers.
    'decorative' => false,
])

@php
    use App\Support\Brand;

    $file = $variant === 'mark' ? Brand::MARK : Brand::FULL;
    $src = Brand::url($file);
    $ratio = Brand::ratio($file);
@endphp

@if ($src)
    <img src="{{ $src }}"
         @if ($decorative)
             alt="" aria-hidden="true"
         @else
             alt="{{ setting('site_name', 'РАТО') }}"
         @endif
         {{-- Reserves the width before the file loads, so the header does not shift. --}}
         @if ($ratio) style="aspect-ratio: {{ $ratio }}" @endif
         {{-- No default height: merging one would collide with the caller's
              (h-9 vs h-10) and resolve only by stylesheet order. Callers size it. --}}
         {{ $attributes }}>
@else
    {{--
        Fallback until the real logo is added to public/images/ — see the README
        there. Keeps the header intact instead of rendering a broken image.
    --}}
    <span {{ $attributes->merge(['class' => 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-900 text-sm font-bold text-white']) }}
          aria-hidden="true">PA</span>
@endif
