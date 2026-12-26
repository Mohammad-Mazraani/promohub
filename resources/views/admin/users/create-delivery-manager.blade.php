<x-layouts.admin :title="__('Add delivery manager')">
    <x-ui.page-header :title="__('Add delivery manager')" :subtitle="__('Create an account for a delivery manager.')" />

    <x-ui.card padding="p-5">
        <form method="POST" action="{{ route('admin.users.delivery-managers.store') }}" class="flex max-w-xl flex-col gap-4">
            @csrf

            <x-ui.input name="name" :label="__('Name')" required maxlength="255" />
            <x-ui.input name="email" type="email" :label="__('Email')" required maxlength="255" />
            <x-ui.input name="phone" type="tel" :label="__('Phone (optional)')" maxlength="30" />
            <x-ui.input name="password" type="password" :label="__('Password')" required autocomplete="new-password" />
            <x-ui.input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />

            <div class="flex gap-2">
                <x-ui.button type="submit">{{ __('Create account') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('admin.users.index')">{{ __('Cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.admin>
