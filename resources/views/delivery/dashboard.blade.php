<x-layouts.delivery :title="__('My deliveries')">
    @php
        $tabs = [
            'todo' => [__('To do'), $counts['pending'] + $counts['shipped']],
            'delivered' => [__('Delivered'), $counts['delivered']],
            'cancelled' => [__('Cancelled'), $counts['cancelled']],
        ];
        $statusLabels = [
            'pending' => __('Pending'),
            'shipped' => __('Shipped'),
            'delivered' => __('Delivered'),
            'cancelled' => __('Cancelled'),
        ];
        $statusTones = [
            'pending' => 'warning',
            'shipped' => 'primary',
            'delivered' => 'success',
            'cancelled' => 'danger',
        ];
    @endphp

    <x-ui.page-header :title="__('My deliveries')" :subtitle="__('Welcome, :name', ['name' => auth()->user()->name])" />

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat :label="__('Pending')" :value="$counts['pending']" icon="clock" />
        <x-ui.stat :label="__('Shipped')" :value="$counts['shipped']" icon="truck" />
        <x-ui.stat :label="__('Delivered')" :value="$counts['delivered']" icon="check" />
    </div>

    <nav class="flex flex-wrap gap-2" aria-label="{{ __('Filter deliveries') }}">
        @foreach ($tabs as $key => [$label, $count])
            <a href="{{ route('delivery.dashboard', ['tab' => $key]) }}"
               @if ($tab === $key) aria-current="page" @endif
               class="rounded-ui border px-3.5 py-2 text-sm font-semibold {{ $tab === $key ? 'border-primary bg-primary text-on-primary' : 'border-line bg-surface text-ink-2 hover:bg-surface-2' }}">
                {{ $label }} <span class="opacity-75">({{ $count }})</span>
            </a>
        @endforeach
    </nav>

    <div class="flex flex-col gap-4">
        @forelse ($deliveries as $delivery)
            @php
                $order = $delivery->order;
                $status = $delivery->status->value;
                $isPaid = $order->payment_status === \App\Enums\PaymentStatus::Paid;
            @endphp
            <x-ui.card padding="p-5">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="break-all font-bold">{{ $order->order_number }}</h2>
                            <x-ui.badge :tone="$statusTones[$status]">{{ $statusLabels[$status] }}</x-ui.badge>
                        </div>
                        <div class="mt-1 text-xs text-muted">
                            @if ($delivery->delivered_at)
                                {{ __('Delivered :date', ['date' => $delivery->delivered_at->format('d/m/Y H:i')]) }}
                            @elseif ($delivery->cancelled_at)
                                {{ __('Cancelled :date', ['date' => $delivery->cancelled_at->format('d/m/Y H:i')]) }}
                            @elseif ($delivery->shipped_at)
                                {{ __('Shipped :date', ['date' => $delivery->shipped_at->format('d/m/Y H:i')]) }}
                            @elseif ($delivery->assigned_at)
                                {{ __('Assigned :date', ['date' => $delivery->assigned_at->format('d/m/Y H:i')]) }}
                            @endif
                        </div>
                    </div>
                    @if ($status !== 'cancelled')
                        <div class="text-end">
                            <div class="text-xs text-muted">{{ $isPaid ? __('Cash collected') : __('Cash to collect') }}</div>
                            <div class="text-xl font-bold">${{ number_format((float) $order->total, 2) }}</div>
                        </div>
                    @endif
                </div>

                <div class="grid gap-6 pt-4 md:grid-cols-2">
                    <div>
                        <h3 class="mb-2 text-sm font-bold">{{ __('Deliver to') }}</h3>
                        <div class="font-semibold">{{ $order->shipping_name }}</div>
                        <a href="tel:{{ $order->shipping_phone }}" class="mt-1 inline-flex items-center gap-2 text-sm font-semibold text-primary-strong hover:underline">
                            <x-ui.icon name="phone" class="h-4 w-4" />{{ $order->shipping_phone }}
                        </a>
                        <div class="mt-1 flex items-start gap-2 text-sm text-ink-2">
                            <x-ui.icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0" />
                            <span class="min-w-0 break-words">{{ $order->shipping_address }}, {{ $order->shipping_city }}</span>
                        </div>
                        @if ($order->notes)
                            <p class="mt-2 break-words text-sm text-muted">{{ __('Note: :note', ['note' => $order->notes]) }}</p>
                        @endif
                    </div>

                    <div>
                        <h3 class="mb-2 text-sm font-bold">{{ __('Pick up from') }}</h3>
                        <div class="flex flex-col gap-3">
                            @foreach ($order->items->groupBy('vendor_id') as $items)
                                @php $shop = $items->first()->vendor; @endphp
                                <div class="rounded-ui bg-surface-2 p-3 text-sm">
                                    <div class="font-semibold">{{ $shop->shop_name }}</div>
                                    @if ($shop->address || $shop->city || $shop->phone)
                                        <div class="text-muted">{{ collect([$shop->address, $shop->city, $shop->phone])->filter()->implode(' · ') }}</div>
                                    @endif
                                    <ul class="mt-1 text-ink-2">
                                        @foreach ($items as $item)
                                            <li>{{ $item->quantity }} × {{ $item->title }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if ($status === 'pending')
                    <form method="POST" action="{{ route('delivery.deliveries.ship', $delivery) }}" class="mt-4 border-t border-line pt-4">
                        @csrf @method('PATCH')
                        <x-ui.button type="submit"><x-ui.icon name="truck" class="h-4 w-4" />{{ __('Mark as shipped') }}</x-ui.button>
                    </form>
                @elseif ($status === 'shipped')
                    <form method="POST" action="{{ route('delivery.deliveries.deliver', $delivery) }}" class="mt-4 border-t border-line pt-4"
                          onsubmit="return confirm(@js(__('Did the customer receive the order and pay in cash? This cannot be undone.')))">
                        @csrf @method('PATCH')
                        <x-ui.button type="submit"><x-ui.icon name="check" class="h-4 w-4" />{{ __('Mark as delivered') }}</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card>
                <p class="text-muted">{{ $tab === 'todo' ? __('Nothing to deliver right now.') : __('No deliveries here yet.') }}</p>
            </x-ui.card>
        @endforelse
    </div>

    {{ $deliveries->links() }}
</x-layouts.delivery>
