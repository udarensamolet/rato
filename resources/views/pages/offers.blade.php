<x-layouts.public
    title="Продукти и оферти"
    description="Бои, грундове, мазилки и лепила от PATO. Ориентировъчни цени и срокове за изпълнение."
    :schemas="$schemas ?? []">

    <section class="border-b border-brand-100 bg-brand-50">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h1 class="text-3xl font-bold tracking-tight text-brand-900 sm:text-4xl">Продукти и оферти</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-900/75">
                Посочените цени са начални и зависят от количеството и избрания нюанс.
                Пишете ни какво ви трябва и ще ви върнем точна оферта.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        @if ($products->isEmpty())
            <p class="rounded-xl border border-brand-100 bg-brand-50 p-8 text-center text-brand-900/70">
                В момента няма публикувани продукти. Свържете се с нас за наличности.
            </p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-ui.offer-card :product="$product" />
                @endforeach
            </div>
        @endif

        <div class="mt-12 rounded-xl border border-brand-100 bg-brand-50 p-6 sm:p-8">
            <h2 class="text-xl font-semibold text-brand-900">Не сте сигурни какво ви трябва?</h2>
            <p class="mt-2 max-w-2xl text-brand-900/70">
                Кажете ни каква е повърхността и колко квадрата ще боядисвате — ще изчислим количеството вместо вас.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <x-ui.button :href="route('order')" variant="accent">Попитай за оферта</x-ui.button>
                <x-ui.button :href="route('colors')" variant="outline">Виж цветовете</x-ui.button>
            </div>
        </div>
    </section>
</x-layouts.public>
