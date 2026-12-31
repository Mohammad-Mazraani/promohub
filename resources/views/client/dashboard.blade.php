<x-layouts.client :title="__('My account')">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-10 sm:px-8">
        <x-ui.page-header :title="__('Welcome, :name', ['name' => auth()->user()->name])" :subtitle="__('Your orders, invoices and deliveries in one place.')">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('client.orders.index')"><x-ui.icon name="package" class="h-4 w-4" />{{ __('My orders') }}</x-ui.button>
                <x-ui.button href="{{ route('catalogue.index') }}">{{ __('Browse deals') }}<x-ui.icon name="arrow-right" class="h-4 w-4" /></x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.stat :label="__('Orders')" :value="auth()->user()->orders()->count()" icon="package" />
            <x-ui.stat :label="__('In cart')" :value="auth()->user()->cartItems()->sum('quantity')" icon="cart" />
            <x-ui.stat :label="__('Waiting for delivery')" :value="auth()->user()->orders()->where('status', 'pending')->count()" icon="truck" />
        </div>
    </div>
</x-layouts.client>
