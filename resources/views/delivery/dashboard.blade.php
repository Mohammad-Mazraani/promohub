<x-layouts.delivery :title="__('My deliveries')">
    <x-ui.page-header :title="__('My deliveries')" :subtitle="__('Welcome, :name', ['name' => auth()->user()->name])" />

    @php $assigned = auth()->user()->assignedDeliveries(); @endphp

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat :label="__('Pending')" :value="(clone $assigned)->where('status', 'pending')->count()" icon="clock" />
        <x-ui.stat :label="__('Shipped')" :value="(clone $assigned)->where('status', 'shipped')->count()" icon="truck" />
        <x-ui.stat :label="__('Delivered')" :value="(clone $assigned)->where('status', 'delivered')->count()" icon="check" />
    </div>

    <x-ui.card :title="__('Assigned to me')">
        <p class="text-muted">{{ __('No deliveries assigned yet. The list and status updates come in Sprint 4.') }}</p>
    </x-ui.card>
</x-layouts.delivery>
