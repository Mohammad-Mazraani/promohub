<x-layouts.admin :title="__('Admin dashboard')">
    <x-ui.page-header :title="__('Platform overview')" :subtitle="__('Welcome, :name', ['name' => auth()->user()->name])" />

    @php
        $pendingVendors = \App\Models\Vendor::where('status', 'pending')->count();
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="__('Users')" :value="\App\Models\User::count()" icon="users" />
        <x-ui.stat :label="__('Approved vendors')" :value="\App\Models\Vendor::where('status', 'approved')->count()" icon="store"
                   :hint="$pendingVendors ? __(':count waiting for approval', ['count' => $pendingVendors]) : null" hint-tone="warning" />
        <x-ui.stat :label="__('Live promotions')" :value="\App\Models\Promotion::visible()->count()" icon="tag" />
        <x-ui.stat :label="__('Orders')" :value="\App\Models\Order::count()" icon="package" />
    </div>

    <x-ui.card :title="__('Reports')">
        <p class="text-muted">{{ __('Sales, best vendors and top promotions will appear here in Sprint 4.') }}</p>
    </x-ui.card>
</x-layouts.admin>
