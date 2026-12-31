<x-layouts.public :title="__('Every deal in town')">

    <section class="mx-auto grid max-w-7xl items-center gap-10 px-4 pb-14 pt-12 sm:px-8 lg:grid-cols-[1.1fr_1fr]">
        <div class="flex flex-col gap-6">
        <span class="text-[13px] font-semibold uppercase tracking-[.12em] text-primary-strong">{{ __("Lebanon's promotion marketplace") }}</span>
        <h1 class="max-w-3xl text-5xl font-bold leading-none tracking-tight sm:text-[64px]">
            {{ __('Every deal in town.') }} <span class="text-primary-strong">{{ __('One cart.') }}</span>
        </h1>
        <p class="max-w-xl text-lg text-muted">{{ __('Shop promotions from many vendors at once. Check out once, get one invoice, pay cash when it arrives.') }}</p>
        <div class="flex flex-wrap gap-3">
            <x-ui.button size="lg" :href="route('catalogue.index')">{{ __('Browse all deals') }}<x-ui.icon name="arrow-right" class="h-[18px] w-[18px]" /></x-ui.button>
            <x-ui.button size="lg" variant="secondary" :href="route('vendor.register')"><x-ui.icon name="store" class="h-[18px] w-[18px]" />{{ __('Sell on PromoHub') }}</x-ui.button>
        </div>
        </div>

        {{-- Three overlapping pictures, decoration only --}}
        <div class="relative mx-auto aspect-[10/9] w-full max-w-lg" aria-hidden="true">
            <img src="{{ asset('images/hero/jacket.webp') }}" alt="" class="absolute end-0 top-0 w-[62%] rotate-6 rounded-card border-4 border-surface shadow-xl">
            <img src="{{ asset('images/hero/perfume.webp') }}" alt="" class="absolute bottom-0 end-[6%] w-[56%] rotate-3 rounded-card border-4 border-surface shadow-xl">
            <img src="{{ asset('images/hero/earbuds.webp') }}" alt="" class="absolute start-0 top-[24%] w-[64%] -rotate-6 rounded-card border-4 border-surface shadow-2xl">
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
                    class="group block overflow-hidden rounded-card border border-line bg-surface shadow-sm transition duration-200 hover:border-primary hover:shadow-lg">
                        {{-- Picture: public/images/categories/{slug}.webp; other categories get the icon --}}
                        <div class="aspect-[4/3] overflow-hidden bg-primary-soft">
                            @if (is_file(public_path('images/categories/'.$category->slug.'.webp')))
                                <img src="{{ asset('images/categories/'.$category->slug.'.webp') }}" alt="" class="h-full w-full object-cover transition duration-300 motion-safe:group-hover:scale-105">
                            @else
                                <div class="flex h-full items-center justify-center text-primary-strong">
                                    <x-ui.icon name="tag" class="h-12 w-12" />
                                </div>
                            @endif
                        </div>
                        <div class="flex items-center justify-between gap-2 px-4 py-3.5">
                            <span class="font-semibold text-ink">{{ $category->name }}</span>
                            <x-ui.icon name="arrow-right" class="h-4 w-4 text-primary-strong" />
                        </div>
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
