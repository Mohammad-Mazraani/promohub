<x-layouts.vendor :title="__('Vendor dashboard')">
    @php $shop = auth()->user()->vendor; @endphp

    <x-ui.page-header :title="$shop?->shop_name ?? __('Vendor dashboard')" :subtitle="__('Welcome, :name', ['name' => auth()->user()->name])" />

    @if ($shop?->isApproved())
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-ui.stat :label="__('My promotions')" :value="$shop->promotions()->count()" icon="tag" />
            <x-ui.stat :label="__('Live now')" :value="$shop->promotions()->visible()->count()" icon="clock" />
            <x-ui.stat :label="__('Items sold')" :value="$shop->orderItems()->sum('quantity')" icon="package" />
        </div>
    @else
        <x-ui.alert tone="warning">{{ __('Your shop is waiting for admin approval.') }}</x-ui.alert>
    @endif
</x-layouts.vendor>
