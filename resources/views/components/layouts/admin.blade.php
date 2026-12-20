@props(['title' => null])

@php
    $items = [
        ['label' => __('Dashboard'), 'icon' => 'chart', 'route' => 'admin.dashboard'],
        ['label' => __('Vendor approvals'), 'icon' => 'shield', 'route' => 'admin.vendors.index', 'active' => 'admin.vendors.*'],
        ['label' => __('Users'), 'icon' => 'users', 'route' => 'admin.users.index', 'active' => 'admin.users.*'],
        ['label' => __('Categories'), 'icon' => 'layers', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*'],
        ['label' => __('Promotions'), 'icon' => 'tag', 'route' => 'admin.promotions.index', 'active' => 'admin.promotions.*'],
        ['label' => __('Orders & invoices'), 'icon' => 'file', 'route' => 'admin.orders.index', 'active' => 'admin.orders.*'],
        ['label' => __('Deliveries'), 'icon' => 'truck', 'route' => 'admin.deliveries.index', 'active' => 'admin.deliveries.*'],
    ];
@endphp

<x-layouts.dashboard :title="$title" :role-label="__('Administrator')" :items="$items">
    {{ $slot }}
</x-layouts.dashboard>
