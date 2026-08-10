@props(['family', 'count' => 0])

<a href="{{ route('colors', ['family' => $family->value]) }}"
   class="group flex items-center gap-3 rounded-xl border border-brand-100 bg-white p-3 transition hover:border-brand-300 hover:shadow-md">
    <span class="h-10 w-10 shrink-0 rounded-lg border border-black/5"
          style="background-color: {{ $family->sampleHex() }}"
          aria-hidden="true"></span>
    <span class="min-w-0">
        <span class="block truncate font-semibold text-brand-900">{{ $family->label() }}</span>
        <span class="block text-sm text-brand-900/60">{{ $count }} {{ $count === 1 ? 'цвят' : 'цвята' }}</span>
    </span>
</a>
