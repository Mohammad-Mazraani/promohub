@props(['promotion'])

{{-- One promotion in a grid (home, catalogue, shop page). Expects ->vendor and ->category loaded. --}}
<article {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-card border border-line bg-surface shadow-sm transition duration-200 hover:border-primary hover:shadow-lg motion-safe:hover:-translate-y-1']) }}>
    <a href="{{ route('promotions.show', $promotion) }}" class="relative block overflow-hidden" tabindex="-1" aria-hidden="true">
        @if ($promotion->image_path)
            <img src="{{ asset('storage/'.$promotion->image_path) }}" alt="" loading="lazy" class="h-[200px] w-full object-cover transition duration-300 motion-safe:group-hover:scale-105">
        @else
            <div class="flex h-[200px] items-center justify-center bg-primary-soft text-primary-strong">
                <x-ui.icon name="tag" class="h-12 w-12" />
            </div>
        @endif
        <span class="absolute start-3 top-3 rounded-ui bg-hot px-2 py-1 font-display text-[15px] font-bold text-white dark:bg-primary dark:text-on-primary">-{{ $promotion->discount_percent }}%</span>
        <span class="absolute bottom-2.5 end-2.5 flex items-center gap-1 rounded-ui bg-surface/90 px-2 py-0.5 text-xs font-semibold text-ink">
            <x-ui.icon name="clock" class="h-3 w-3" />
            {{ __('Ends :when', ['when' => $promotion->end_date->diffForHumans()]) }}
        </span>
    </a>

    <div class="flex flex-col gap-2.5 p-4">
        <div class="flex justify-between gap-2 text-xs text-muted">
            @if ($promotion->vendor)
                <a href="{{ route('stores.show', $promotion->vendor) }}" class="hover:text-primary-strong">{{ $promotion->vendor->shop_name }}</a>
            @endif
            <span>{{ $promotion->category?->name }}</span>
        </div>
        <a href="{{ route('promotions.show', $promotion) }}" class="min-h-[40px] text-[15px] font-semibold leading-snug text-ink hover:text-primary-strong">{{ $promotion->title }}</a>
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-baseline gap-2">
                <span class="font-display text-[22px] font-bold text-ink dark:text-primary">${{ number_format($promotion->sale_price, 2) }}</span>
                <span class="text-[13px] text-muted line-through">${{ number_format($promotion->original_price, 2) }}</span>
            </div>
            @if (auth()->user()?->isClient())
                <form method="POST" action="{{ route('cart.store') }}">
                    @csrf
                    <input type="hidden" name="promotion_id" value="{{ $promotion->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <x-ui.button type="submit" variant="secondary" size="sm" :title="__('Add one to your cart')">
                        <x-ui.icon name="plus" class="h-4 w-4" />{{ __('Add') }}
                    </x-ui.button>
                </form>
            @else
                <x-ui.button variant="secondary" size="sm" :href="route('promotions.show', $promotion)">{{ __('View') }}</x-ui.button>
            @endif
        </div>
    </div>
</article>
