@php
    $money = fn ($value) => '$'.number_format((float) $value, 2);

    $statusFor = fn ($order) => $order->status->value === 'cancelled'
        ? 'cancelled'
        : ($order->delivery?->status?->value ?? 'pending');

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

<x-layouts.client :title="__('My orders')">

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-8">

        {{-- Page header --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

            <h1 class="font-display text-3xl font-bold text-ink">
                {{ __('My orders') }}
            </h1>

            <a href="{{ route('catalogue.index') }}"
                class="font-semibold text-primary-strong hover:underline">
                {{ __('Continue shopping') }}
            </a>

        </div>

        @if ($orders->isEmpty())

            {{-- Empty state --}}
            <div class="rounded-card border border-line bg-surface p-12 text-center">

                <x-ui.icon name="cart"
                        class="mx-auto mb-4 h-12 w-12 text-muted" />

                <h2 class="text-xl font-bold text-ink">
                    {{ __('No orders yet') }}
                </h2>

                <p class="mb-6 mt-2 text-muted">
                    {{ __('Your orders will appear here after checkout.') }}
                </p>

                <x-ui.button :href="route('catalogue.index')">
                    {{ __('Browse deals') }}
                </x-ui.button>

            </div>

        @else

            <div class="grid items-start gap-6 lg:grid-cols-[280px_minmax(0,1fr)]">

                {{-- Order list --}}
                <nav aria-label="{{ __('Order history') }}"
                    class="space-y-3">

                    @foreach ($orders as $order)

                        @php
                            $status = $statusFor($order);
                            $isSelected = $selectedOrder->id === $order->id;
                        @endphp

                        <a href="{{ route('client.orders.index', ['order' => $order->id]) }}"
                            @if ($isSelected) aria-current="page" @endif
                            @class([
                                'block rounded-card border bg-surface p-4 transition hover:bg-surface-2',
                                'border-primary ring-1 ring-primary' => $isSelected,
                                'border-line' => ! $isSelected,
                            ])>

                            <div class="flex flex-wrap items-center justify-between gap-2">

                                <span class="break-all font-semibold text-ink">
                                    {{ $order->order_number }}
                                </span>

                                <x-ui.badge :tone="$statusTones[$status]">
                                    {{ $statusLabels[$status] }}
                                </x-ui.badge>

                            </div>

                            <p class="mt-2 text-xs text-muted">
                                {{ $order->created_at->translatedFormat('d M Y') }}
                            </p>

                            <div class="mt-2 flex items-center justify-between gap-2">

                                <span class="text-xs text-muted">
                                    {{ __('Products: :count', ['count' => $order->items_count]) }}
                                </span>

                                <span class="font-bold text-ink">
                                    {{ $money($order->total) }}
                                </span>

                            </div>

                        </a>

                    @endforeach

                </nav>

                {{-- Selected order --}}
                @php
                    $status = $statusFor($selectedOrder);
                    $delivery = $selectedOrder->delivery;

                    $steps = [
                        [
                            'label' => __('Order placed'),
                            'time' => $selectedOrder->created_at,
                            'completed' => true,
                        ],
                        [
                            'label' => __('Shipped'),
                            'time' => $delivery?->shipped_at,
                            'completed' => $delivery?->shipped_at !== null
                                || in_array($status, ['shipped', 'delivered']),
                        ],
                        [
                            'label' => __('Delivered'),
                            'time' => $delivery?->delivered_at,
                            'completed' => $delivery?->delivered_at !== null
                                || $status === 'delivered',
                        ],
                    ];
                @endphp

                <section class="min-w-0 rounded-card border border-line bg-surface p-5 shadow-sm sm:p-6">

                    {{-- Selected order header --}}
                    <div class="mb-6 flex flex-wrap items-start justify-between gap-4 border-b border-line pb-5">

                        <div>

                            <div class="flex flex-wrap items-center gap-2">

                                <h2 class="break-all text-xl font-bold text-ink">
                                    {{ __('Order :number', ['number' => $selectedOrder->order_number]) }}
                                </h2>

                                <x-ui.badge :tone="$statusTones[$status]">
                                    {{ $statusLabels[$status] }}
                                </x-ui.badge>

                            </div>

                            <p class="mt-2 text-sm text-muted">
                                {{ __('Placed on :date', [
                                    'date' => $selectedOrder->created_at->translatedFormat('d M Y, H:i')
                                ]) }}
                            </p>

                        </div>

                        <div class="flex flex-wrap items-center gap-4">

                            <span class="font-display text-2xl font-bold text-ink">
                                {{ $money($selectedOrder->total) }}
                            </span>

                            {{-- US-23: the invoice page --}}
                            @if ($selectedOrder->invoice && \Illuminate\Support\Facades\Route::has('client.invoices.show'))
                                <x-ui.button variant="secondary" size="sm" :href="route('client.invoices.show', $selectedOrder->invoice)">
                                    <x-ui.icon name="file" class="h-4 w-4" />{{ __('View invoice') }}
                                </x-ui.button>
                            @endif

                            {{-- US-24: Cancel pending order --}}
                            @if ($selectedOrder->status === \App\Enums\OrderStatus::Pending
                                && $delivery?->status === \App\Enums\DeliveryStatus::Pending)

                                <form method="POST"
                                    action="{{ route('client.orders.cancel', ['order' => $selectedOrder->id]) }}"
                                    onsubmit="return window.confirm(@js(__('Are you sure you want to cancel this order?')))">

                                    @csrf
                                    @method('PATCH')

                                    <x-ui.button
                                        variant="ghost"
                                        size="sm"
                                        type="submit"
                                        class="!bg-danger-soft !text-danger hover:opacity-80"
                                    >
                                        {{ __('Cancel order') }}
                                    </x-ui.button>

                                </form>

                            @endif
                        </div>

                    </div>

                    <div class="grid gap-8 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">

                        {{-- Tracking timeline --}}
                        <div>

                            <h3 class="mb-5 font-bold text-ink">
                                {{ __('Delivery tracking') }}
                            </h3>

                            <ol>

                                @foreach ($steps as $step)

                                    <li class="relative flex gap-3 pb-6 last:pb-0">

                                        @unless ($loop->last)
                                            <span class="absolute bottom-0 start-2 top-5 border-s border-line"
                                                aria-hidden="true"></span>
                                        @endunless

                                        <span
                                            aria-hidden="true"
                                            @class([
                                                'relative mt-1 h-4 w-4 shrink-0 rounded-full',
                                                'bg-primary' => $step['completed'],
                                                'border border-line bg-surface-2' => ! $step['completed'],
                                            ])>
                                        </span>

                                        <div>

                                            <p @class([
                                                'font-semibold',
                                                'text-ink' => $step['completed'],
                                                'text-muted' => ! $step['completed'],
                                            ])>
                                                {{ $step['label'] }}
                                            </p>

                                            <p class="mt-1 text-xs text-muted">

                                                @if ($step['time'])
                                                    {{ $step['time']->translatedFormat('d M Y, H:i') }}
                                                @elseif ($step['completed'])
                                                    {{ __('Time unavailable') }}
                                                @else
                                                    {{ __('Not reached yet') }}
                                                @endif

                                            </p>

                                        </div>

                                    </li>

                                @endforeach

                            </ol>

                            @if ($status === 'cancelled')

                                <div class="mt-5 rounded-ui bg-danger-soft p-4 text-sm text-danger">

                                    <p class="font-semibold">
                                        {{ __('Order cancelled') }}
                                    </p>

                                    @if ($selectedOrder->cancelled_at ?? $delivery?->cancelled_at)
                                        <p class="mt-1 text-xs">
                                            {{ ($selectedOrder->cancelled_at ?? $delivery?->cancelled_at)->translatedFormat('d M Y, H:i') }}
                                        </p>
                                    @endif

                                </div>

                            @endif

                        </div>

                        {{-- Items grouped by vendor --}}
                        <div class="min-w-0">

                            <h3 class="mb-4 font-bold text-ink">
                                {{ __('Items') }}
                            </h3>

                            <div class="space-y-4">

                                @forelse ($itemsByVendor as $vendorItems)

                                    <div class="rounded-ui border border-line">

                                        <div class="flex items-center gap-2 rounded-t-ui border-b border-line bg-surface-2 p-3">

                                            <x-ui.icon name="tag"
                                                    class="h-4 w-4 text-primary-strong" />

                                            <h4 class="font-semibold text-ink">
                                                {{ $vendorItems->first()->vendor?->shop_name ?? __('Unknown vendor') }}
                                            </h4>

                                        </div>

                                        <div class="divide-y divide-line">

                                            @foreach ($vendorItems as $item)

                                                <div class="flex items-start justify-between gap-4 p-3">

                                                    <div class="min-w-0">

                                                        <p class="break-words font-medium text-ink">
                                                            {{ $item->title }}
                                                        </p>

                                                        <p class="mt-1 text-xs text-muted">
                                                            {{ __('Quantity: :count', ['count' => $item->quantity]) }}
                                                        </p>

                                                    </div>

                                                    <span class="shrink-0 font-semibold text-ink">
                                                        {{ $money($item->line_total) }}
                                                    </span>

                                                </div>

                                            @endforeach

                                        </div>

                                    </div>

                                @empty

                                    <p class="text-sm text-muted">
                                        {{ __('No items found.') }}
                                    </p>

                                @endforelse

                            </div>

                            {{-- Order summary --}}
                            <div class="mt-5 space-y-3 border-t border-line pt-5 text-sm">

                                <div class="flex justify-between">
                                    <span class="text-muted">{{ __('Subtotal') }}</span>
                                    <span class="font-semibold text-ink">
                                        {{ $money($selectedOrder->subtotal) }}
                                    </span>
                                </div>

                                <div class="flex justify-between">
                                    <span class="text-muted">{{ __('Delivery fee') }}</span>
                                    <span class="font-semibold text-ink">
                                        {{ $money($selectedOrder->delivery_fee) }}
                                    </span>
                                </div>

                                @if ($selectedOrder->tax_amount > 0)
                                    <div class="flex justify-between">
                                        <span class="text-muted">{{ __('Tax') }}</span>
                                        <span class="font-semibold text-ink">
                                            {{ $money($selectedOrder->tax_amount) }}
                                        </span>
                                    </div>
                                @endif

                                <div class="flex justify-between border-t border-line pt-3 font-bold text-ink">
                                    <span>{{ __('Total') }}</span>
                                    <span>{{ $money($selectedOrder->total) }}</span>
                                </div>

                            </div>

                        </div>

                    </div>

                </section>

            </div>

        @endif

    </div>

</x-layouts.client>
