@props(['title' => null])

@php
    $items = [
        ['label' => __('Dashboard'), 'icon' => 'chart', 'route' => 'vendor.dashboard'],
        ['label' => __('My promotions'), 'icon' => 'tag', 'route' => 'vendor.promotions.index', 'active' => 'vendor.promotions.*'],
        ['label' => __('Orders'), 'icon' => 'package', 'route' => 'vendor.orders.index', 'active' => 'vendor.orders.*'],
        ['label' => __('Store profile'), 'icon' => 'store', 'route' => 'vendor.shop.edit', 'active' => 'vendor.shop.*'],
        ['label' => __('Reports'), 'icon' => 'file', 'route' => 'vendor.reports'],
    ];
@endphp

<x-layouts.dashboard :title="$title" :role-label="__('Vendor')" :items="$items">
    {{ $slot }}
</x-layouts.dashboard>
