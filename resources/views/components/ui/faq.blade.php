@props([
    'entries',
    'title' => 'Често задавани въпроси',
    'lead' => null,
])

@if ($entries->isNotEmpty())
    {{--
        Plain <details> elements: no JavaScript, and the answer text is present
        in the HTML whether or not it is expanded — which is what lets search
        engines and answer engines read it.
    --}}
    <section {{ $attributes->merge(['class' => 'mx-auto max-w-3xl px-4 sm:px-6']) }}>
        <x-ui.section-heading eyebrow="Въпроси" :title="$title" :lead="$lead" />

        <div class="mt-8 divide-y divide-brand-100 border-y border-brand-100">
            @foreach ($entries as $entry)
                <details class="group py-4">
                    <summary class="flex cursor-pointer items-start justify-between gap-4 text-left font-semibold text-brand-900">
                        <span>{{ $entry['question'] }}</span>
                        <svg class="mt-1 h-5 w-5 shrink-0 text-brand-700 transition group-open:rotate-180"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </summary>
                    <p class="mt-3 pr-9 leading-relaxed text-brand-900/75">{{ $entry['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
@endif
