@props(['link', 'message' => null])

{{--
    One ordering channel. Always an outbound link — nothing is submitted to
    RATO's server from this page.

    When a message is passed (the order page personalises it with the chosen
    colour) the href must be rebuilt from it, not just the copy block: WhatsApp
    and mailto carry the text in the URL itself.
--}}
@php $href = $message === null ? $link->order_url : $link->orderUrlWith($message); @endphp

<a href="{{ $href }}"
   @if (str_starts_with($href, 'http')) target="_blank" rel="noopener noreferrer" @endif
   class="group flex items-center gap-4 rounded-xl border border-brand-100 bg-white p-4 shadow-sm transition hover:border-brand-300 hover:shadow-md">
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-900 transition group-hover:bg-brand-900 group-hover:text-white">
        <x-ui.platform-icon :icon="$link->icon ?? 'chat'" class="h-6 w-6" />
    </span>

    <span class="min-w-0 flex-1">
        <span class="block font-semibold text-brand-900">{{ $link->label }}</span>
        <span class="block text-sm text-brand-900/60">
            @if ($link->needs_manual_message)
                Копирайте съобщението и го изпратете
            @else
                Съобщението се попълва автоматично
            @endif
        </span>
    </span>

    <svg class="h-5 w-5 shrink-0 text-brand-300 transition group-hover:translate-x-0.5 group-hover:text-brand-900"
         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
    </svg>
</a>
