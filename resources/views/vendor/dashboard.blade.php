<x-layouts.vendor :title="__('Vendor dashboard')">
    <x-ui.page-header
    :title="$shop?->shop_name ?? __('Vendor dashboard')"
    :subtitle="__('Welcome, :name', ['name' => auth()->user()->name])">

    @if ($shop?->isApproved())
        <x-slot:actions>
            <x-ui.button :href="route('vendor.promotions.create')">
                {{ __('Create promotion') }}
            </x-ui.button>
        </x-slot:actions>
    @endif

    </x-ui.page-header>

    @if ($shop?->isApproved())
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-ui.stat :label="__('My promotions')" :value="$shop->promotions()->count()" icon="tag" />
            <x-ui.stat :label="__('Live now')" :value="$shop->promotions()->visible()->count()" icon="clock" />
            <x-ui.stat :label="__('Items sold')" :value="$shop->orderItems()->whereHas('order', fn ($order) => $order->where('status', '!=', \App\Enums\OrderStatus::Cancelled))->sum('quantity')" icon="package" />
        </div>

        {{-- US-29: sales report --}}
        <x-ui.card :title="__('Sales this month')">
            <p class="-mt-2 mb-4 text-sm text-muted">{{ __('Delivered orders only, without the delivery fee.') }}</p>

            <x-ui.table>
                <x-slot:head>
                    <th scope="col">{{ __('Revenue') }}</th>
                    <th scope="col">{{ __('Orders') }}</th>
                    <th scope="col">{{ __('Items') }}</th>
                </x-slot:head>
                <tr>
                    <td class="font-semibold">${{ number_format($report['revenue'], 2) }}</td>
                    <td>{{ $report['orders'] }}</td>
                    <td>{{ $report['items'] }}</td>
                </tr>
            </x-ui.table>

            <h3 class="mb-3 mt-6 font-bold">{{ __('Top promotions') }}</h3>

            @if ($report['topPromotions']->isEmpty())
                <p class="text-muted">{{ __('No delivered orders this month yet.') }}</p>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th scope="col">{{ __('Promotion') }}</th>
                        <th scope="col">{{ __('Sold') }}</th>
                        <th scope="col">{{ __('Revenue') }}</th>
                    </x-slot:head>
                    @foreach ($report['topPromotions'] as $promotion)
                        <tr>
                            <td class="font-medium">{{ $promotion->title }}</td>
                            <td>{{ $promotion->sold }}</td>
                            <td class="font-semibold">${{ number_format((float) $promotion->revenue, 2) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    @elseif ($shop?->status?->value === 'rejected')
        <x-ui.alert tone="error">
            {{ __('Your shop was not approved.') }}
            @if ($shop->rejection_reason)
                <br>{{ __('Reason') }}: {{ $shop->rejection_reason }}
            @endif
        </x-ui.alert>
    @elseif ($shop?->status?->value === 'suspended')
        <x-ui.alert tone="warning">{{ __('Your shop is suspended. Your promotions are hidden until an admin reactivates it.') }}</x-ui.alert>
    @else
        <x-ui.alert tone="warning">{{ __('Your shop is waiting for admin approval.') }}</x-ui.alert>
    @endif
</x-layouts.vendor>
