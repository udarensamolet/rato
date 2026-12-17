{{--
    Not found. Still a 404 status — this only replaces Laravel's English
    default with a page that keeps the visitor, and the crawler, inside the
    site. noindex is belt and braces; the status code already prevents indexing.
--}}
<x-layouts.public
    title="Страницата не е намерена"
    description="Страницата, която търсите, не съществува или е преместена."
    robots="noindex,follow"
    :page-type="false">

    <section class="border-b border-brand-100 bg-brand-50">
        <div class="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6 sm:py-24">
            <p class="text-sm font-semibold uppercase tracking-wide text-brand-700">Грешка 404</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-brand-900 sm:text-4xl">Страницата не е намерена</h1>
            <p class="mx-auto mt-4 max-w-xl text-lg leading-relaxed text-brand-900/75">
                Адресът може да е сгрешен или страницата да е преместена. Продължете оттук:
            </p>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <x-ui.button :href="route('colors')" variant="accent">Цветове</x-ui.button>
                <x-ui.button :href="route('offers')" variant="outline">Продукти</x-ui.button>
                <x-ui.button :href="route('contact')" variant="outline">Контакти</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
