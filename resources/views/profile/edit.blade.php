@php
    // Open the profile inside the user's own layout (admin/vendor/delivery sidebar, or the storefront for clients)
    $layout = match (auth()->user()->role?->value) {
        'admin' => 'layouts.admin',
        'vendor' => 'layouts.vendor',
        'delivery' => 'layouts.delivery',
        default => 'layouts.client',
    };
    $isClient = $layout === 'layouts.client';
@endphp

<x-dynamic-component :component="$layout" :title="__('Profile')">
    <div @class(['flex flex-col gap-6', 'mx-auto max-w-7xl px-4 py-10 sm:px-8' => $isClient])>
        <x-ui.page-header :title="__('Profile')" :subtitle="__('Your account details and password.')" />

        <x-ui.card padding="p-4 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </x-ui.card>

        <x-ui.card padding="p-4 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </x-ui.card>

        <x-ui.card padding="p-4 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </x-ui.card>
    </div>
</x-dynamic-component>
