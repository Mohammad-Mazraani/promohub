<x-layouts.public :title="$promotion->title">
    <section class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-8 lg:grid-cols-2">
        <div class="overflow-hidden rounded-card border border-line bg-surface-2">
            @if ($promotion->image_path)
                <img src="{{ asset('storage/'.$promotion->image_path) }}" alt="{{ $promotion->title }}" class="h-full max-h-[460px] w-full object-cover">
            @else
                <div class="flex h-[320px] items-center justify-center bg-primary-soft text-primary-strong">
                    <x-ui.icon name="tag" class="h-16 w-16" />
                </div>
            @endif
        </div>

        <x-ui.card>
            <div class="flex flex-col gap-4">
                <div class="text-sm text-muted">
                    <a href="{{ route('stores.show', $promotion->vendor) }}" class="hover:text-primary-strong">{{ $promotion->vendor->shop_name }}</a>
                    · {{ $promotion->category->name }}
                </div>

                <h1 class="text-[28px] font-bold leading-tight text-ink">{{ $promotion->title }}</h1>

                <div class="flex flex-wrap items-baseline gap-3">
                    <span class="font-display text-[32px] font-bold text-ink">${{ number_format($promotion->sale_price, 2) }}</span>
                    <span class="text-muted line-through">${{ number_format($promotion->original_price, 2) }}</span>
                    <x-ui.badge tone="success">-{{ $promotion->discount_percent }}%</x-ui.badge>
                </div>

                <p class="font-semibold text-success">
                    {{ __('You save $:amount', ['amount' => number_format($promotion->original_price - $promotion->sale_price, 2)]) }}
                </p>

                <ul class="flex flex-col gap-1 text-ink-2">
                    <li>{{ __(':count left in stock', ['count' => $promotion->stock_quantity]) }}</li>
                    <li>{{ __('Ends :when', ['when' => $promotion->end_date->diffForHumans()]) }}</li>
                </ul>

                <p class="whitespace-pre-line leading-relaxed text-ink-2">{{ $promotion->description }}</p>

                @auth
                    @if (auth()->user()->isClient())
                        <form method="POST" action="{{ route('cart.store') }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <input type="hidden" name="promotion_id" value="{{ $promotion->id }}">
                            <x-ui.input name="quantity" type="number" :label="__('Quantity')" :value="1"
                                        min="1" :max="min($promotion->stock_quantity, 65535)" required class="w-28" />
                            <x-ui.button type="submit">{{ __('Add to cart') }}</x-ui.button>
                        </form>
                    @endif
                @else
                    <x-ui.button :href="route('login')">{{ __('Log in to add to cart') }}</x-ui.button>
                @endauth
            </div>
        </x-ui.card>
    </section>
</x-layouts.public>