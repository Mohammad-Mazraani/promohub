<x-layouts.public :title="__('Every deal in town')">

    <section class="mx-auto flex max-w-7xl flex-col gap-6 px-4 pb-10 pt-12 sm:px-8">
        <span class="text-[13px] font-semibold uppercase tracking-[.12em] text-primary-strong">{{ __("Lebanon's promotion marketplace") }}</span>
        <h1 class="max-w-3xl text-5xl font-bold leading-none tracking-tight sm:text-[64px]">
            {{ __('Every deal in town.') }} <span class="text-primary-strong">{{ __('One cart.') }}</span>
        </h1>
        <p class="max-w-xl text-lg text-muted">{{ __('Shop promotions from many vendors at once. Check out once, get one invoice, pay cash when it arrives.') }}</p>
        <div class="flex flex-wrap gap-3">
            <x-ui.button size="lg" :href="route('catalogue.index')">{{ __('Browse all deals') }}<x-ui.icon name="arrow-right" class="h-[18px] w-[18px]" /></x-ui.button>
            <x-ui.button size="lg" variant="secondary" :href="route('vendor.register')"><x-ui.icon name="store" class="h-[18px] w-[18px]" />{{ __('Sell on PromoHub') }}</x-ui.button>
        </div>
    </section>
    <section id="categories" class="mx-auto flex max-w-7xl flex-col gap-5 px-4 pb-10 sm:px-8">

        <h2 class="text-[28px] font-bold tracking-tight">
            {{ __('Browse by category') }}
        </h2>

        @if ($categories->isEmpty())
            <x-ui.card>
                <p class="text-muted">
                    {{ __('No categories available.') }}
                </p>
            </x-ui.card>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a href="{{ route('catalogue.index', ['category' => $category->slug]) }}"
                    class="block rounded-card hover:opacity-90">
                        <x-ui.card>
                            <div class="flex items-center gap-3">
                                <x-ui.icon name="tag" class="h-6 w-6 text-primary-strong" />

                                <span class="font-semibold text-ink">
                                    {{ $category->name }}
                                </span>
                            </div>
                        </x-ui.card>
                    </a>
                @endforeach
            </div>
        @endif

    </section>

    <section id="deals" class="mx-auto flex max-w-7xl flex-col gap-5 px-4 pb-16 sm:px-8">
        <h2 class="text-[28px] font-bold tracking-tight">{{ __('Hot right now') }}</h2>

        @if ($promotions->isEmpty())
            <x-ui.card><p class="text-muted">{{ __('No promotions yet. Check back soon.') }}</p></x-ui.card>
        @else
            <div class="grid grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-4">
                @foreach ($promotions as $promotion)
                    <x-ui.promo-card :promotion="$promotion" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.public>
