<x-layouts.vendor :title="__('Vendor dashboard')">
    @php $shop = auth()->user()->vendor; @endphp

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
