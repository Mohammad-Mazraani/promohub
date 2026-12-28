<x-layouts.admin :title="__('Promotions')">
    @php
        $tabs = [
            'all' => __('All'),
            'active' => __('Active'),
            'featured' => __('Featured'),
            'blocked' => __('Blocked'),
        ];
        $statusTones = [
            'draft' => 'neutral',
            'active' => 'success',
            'inactive' => 'warning',
            'expired' => 'neutral',
            'blocked' => 'danger',
        ];
    @endphp

    <x-ui.page-header :title="__('Promotions')" :subtitle="__('Block promotions that break the rules, and choose which deals appear on the home page.')" />

    <form method="GET" action="{{ route('admin.promotions.index') }}" class="flex flex-wrap items-end gap-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <x-ui.input name="q" :value="$search" :placeholder="__('Search by title or shop')" class="w-full sm:w-80" :label="__('Search')" />
        <x-ui.button type="submit" variant="secondary">{{ __('Search') }}</x-ui.button>
        @if ($search !== '')
            <x-ui.button variant="ghost" :href="route('admin.promotions.index', ['tab' => $tab])">{{ __('Clear') }}</x-ui.button>
        @endif
    </form>

    <nav class="flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.promotions.index', array_filter(['tab' => $key, 'q' => $search])) }}"
               class="rounded-ui border px-3.5 py-2 text-sm font-semibold {{ $tab === $key ? 'border-primary bg-primary text-on-primary' : 'border-line bg-surface text-ink-2 hover:bg-surface-2' }}">
                {{ $label }} <span class="opacity-75">({{ $counts[$key] }})</span>
            </a>
        @endforeach
    </nav>

    @error('featured_order')
        <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
    @enderror

    @if ($tab === 'featured')
        <x-ui.alert tone="info">{{ __('Featured deals show on the home page from the lowest order number to the highest. Only deals that are live on the site appear there.') }}</x-ui.alert>
    @endif

    <div class="flex flex-col gap-4">
        @forelse ($promotions as $promotion)
            @php $status = $promotion->status->value; @endphp
            <x-ui.card padding="p-5">
                <div class="flex flex-wrap items-center gap-4">
                    <div class="h-16 w-16 shrink-0 overflow-hidden rounded-ui bg-surface-2">
                        @if ($promotion->image_path)
                            <img src="{{ asset('storage/'.$promotion->image_path) }}" alt="" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full items-center justify-center text-muted">
                                <x-ui.icon name="tag" class="h-6 w-6" />
                            </div>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="font-bold">{{ $promotion->title }}</div>
                        <div class="text-sm text-muted">
                            {{ $promotion->vendor?->shop_name }} · {{ $promotion->category?->name }}
                        </div>
                        <div class="mt-1 text-sm text-ink-2">
                            <span class="font-semibold text-ink">${{ $promotion->sale_price }}</span>
                            <span class="line-through text-muted">${{ $promotion->original_price }}</span>
                            · -{{ $promotion->discount_percent }}%
                            · {{ __('Stock: :n', ['n' => $promotion->stock_quantity]) }}
                            · {{ __('Ends :date', ['date' => $promotion->end_date->format('d/m/Y')]) }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :tone="$statusTones[$status] ?? 'neutral'">{{ __(ucfirst($status)) }}</x-ui.badge>
                        @if ($promotion->is_featured)
                            <x-ui.badge tone="hot">{{ __('Featured #:n', ['n' => $promotion->featured_order]) }}</x-ui.badge>
                        @endif
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-4">
                    @if ($status === 'blocked')
                        <form method="POST" action="{{ route('admin.promotions.unblock', $promotion) }}">
                            @csrf @method('PATCH')
                            <x-ui.button type="submit" size="sm">{{ __('Unblock') }}</x-ui.button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.promotions.block', $promotion) }}"
                              onsubmit="return confirm(@js(__('Block this promotion? It will disappear from the site and the vendor cannot publish it again.')))">
                            @csrf @method('PATCH')
                            <x-ui.button type="submit" variant="danger" size="sm">{{ __('Block') }}</x-ui.button>
                        </form>

                        @if ($promotion->is_featured)
                            <form method="POST" action="{{ route('admin.promotions.unfeature', $promotion) }}">
                                @csrf @method('PATCH')
                                <x-ui.button type="submit" variant="secondary" size="sm">{{ __('Remove from home page') }}</x-ui.button>
                            </form>

                            <form method="POST" action="{{ route('admin.promotions.order', $promotion) }}" class="flex items-center gap-2">
                                @csrf @method('PATCH')
                                <label for="order-{{ $promotion->id }}" class="text-sm text-ink-2">{{ __('Order') }}</label>
                                <input id="order-{{ $promotion->id }}" type="number" name="featured_order" min="1" max="999"
                                       value="{{ $promotion->featured_order }}"
                                       class="h-10 w-20 rounded-ui border border-line bg-surface-2 px-3 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
                                <x-ui.button type="submit" variant="soft" size="sm">{{ __('Save') }}</x-ui.button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.promotions.feature', $promotion) }}">
                                @csrf @method('PATCH')
                                <x-ui.button type="submit" variant="soft" size="sm">{{ __('Feature on home page') }}</x-ui.button>
                            </form>
                        @endif
                    @endif
                </div>
            </x-ui.card>
        @empty
            <x-ui.card>
                <p class="text-muted">{{ __('No promotions found.') }}</p>
            </x-ui.card>
        @endforelse
    </div>

    {{ $promotions->links() }}
</x-layouts.admin>
