@props(['title' => null])

@php
    $items = [
        ['label' => __('My deliveries'), 'icon' => 'truck', 'route' => 'delivery.dashboard', 'active' => 'delivery.*'],
        ['label' => __('Profile'), 'icon' => 'user', 'route' => 'profile.edit'],
    ];
@endphp

<x-layouts.dashboard :title="$title" :role-label="__('Delivery manager')" :items="$items">
    {{ $slot }}
</x-layouts.dashboard>
