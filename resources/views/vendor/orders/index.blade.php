<x-layouts.vendor :title="__('Orders')">
    @php
        $labels = ['pending' => __('Pending'), 'shipped' => __('Shipped'), 'delivered' => __('Delivered'), 'cancelled' => __('Cancelled')];
        $tones = ['pending' => 'warning', 'shipped' => 'primary', 'delivered' => 'success', 'cancelled' => 'danger'];
    @endphp

    <x-ui.page-header :title="__('Orders')" :subtitle="__('Your items in customer orders.')" />

    <x-ui.stat :label="__('My revenue this month')" :value="'$'.number_format((float) $revenue, 2)" :hint="__('Delivered orders only')" icon="chart" />

    <nav class="flex flex-wrap gap-2">
        @foreach (['' => __('All')] + $labels as $key => $label)
            <a href="{{ route('vendor.orders.index', array_filter(['status' => $key])) }}"
               class="rounded-ui border px-3.5 py-2 text-sm font-semibold {{ $status == $key ? 'border-primary bg-primary text-on-primary' : 'border-line bg-surface text-ink-2 hover:bg-surface-2' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <div class="flex flex-col gap-4">
        @forelse ($orders as $order)
            @php $state = $order->delivery?->status->value ?? 'pending'; @endphp
            <x-ui.card padding="p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="font-bold">{{ $order->order_number }}</div>
                        <div class="text-xs text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</div>
                    </div>
                    <x-ui.badge :tone="$tones[$state]">{{ $labels[$state] }}</x-ui.badge>
                </div>

                <ul class="mt-3 border-t border-line pt-3 text-sm text-ink-2">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 py-1">
                            <span>{{ $item->quantity }} × {{ $item->title }}</span>
                            <span>${{ number_format((float) $item->line_total, 2) }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-2 text-end font-bold text-ink">
                    {{ __('My amount') }}: ${{ number_format((float) $order->items->sum('line_total'), 2) }}
                </div>
            </x-ui.card>
        @empty
            <x-ui.card>
                <p class="text-muted">{{ __('No orders found.') }}</p>
            </x-ui.card>
        @endforelse
    </div>

    {{ $orders->links() }}
</x-layouts.vendor>
