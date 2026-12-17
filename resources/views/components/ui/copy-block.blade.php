@props(['text'])

{{--
    Copyable order template. Alpine handles the clipboard write with a
    document.execCommand fallback for browsers that block the async
    Clipboard API outside HTTPS (relevant when testing over plain http).
--}}
<div x-data="{
        copied: false,
        copy() {
            const text = this.$refs.source.innerText;

            const done = () => {
                this.copied = true;
                setTimeout(() => this.copied = false, 2500);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
                return;
            }

            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'absolute';
            area.style.left = '-9999px';
            document.body.appendChild(area);
            area.select();
            document.execCommand('copy');
            document.body.removeChild(area);
            done();
        }
     }"
     {{ $attributes->merge(['class' => 'rounded-xl border border-brand-100 bg-brand-50 p-5']) }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        {{-- A label for the box, not a document section, so not a heading. --}}
        <p class="font-semibold text-brand-900">Готово съобщение за поръчка</p>

        <button type="button"
                @click="copy()"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
            <svg x-show="! copied" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
            </svg>
            <svg x-show="copied" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            <span x-text="copied ? 'Копирано!' : 'Копирай текста'">Копирай текста</span>
        </button>
    </div>

    <pre x-ref="source"
         class="mt-4 overflow-x-auto whitespace-pre-wrap break-words rounded-lg bg-white p-4 font-sans text-sm leading-relaxed text-brand-900">{{ $text }}</pre>
</div>
