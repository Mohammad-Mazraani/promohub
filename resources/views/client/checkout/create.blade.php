<x-layouts.client :title="__('Checkout')">
    <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-10 sm:px-8">
        <x-ui.page-header :title="__('Checkout')" :subtitle="__('Pay cash on delivery.')" />

        @error('cart')
            <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
        @enderror

        <x-ui.card :title="__('Order summary')">
            @foreach ($items as $item)
                <div class="flex justify-between gap-3 py-1 text-sm text-ink-2">
                    <span>{{ $item->promotion->title }} × {{ $item->quantity }}</span>
                    <span>${{ number_format($item->line_total, 2) }}</span>
                </div>
            @endforeach

            <div class="mt-3 border-t border-line pt-3 text-sm text-ink-2">
                <div>{{ __('Delivery fee') }}: ${{ number_format($deliveryFee, 2) }}</div>
                <div class="font-bold text-ink">{{ __('Total') }}: ${{ number_format($subtotal + $deliveryFee, 2) }}</div>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('Delivery details')">
            <form method="POST" action="{{ route('checkout.store') }}" class="flex flex-col gap-4">
                @csrf

                <x-ui.input name="shipping_name" :label="__('Name')" :value="auth()->user()->name" required maxlength="100" />
                <x-ui.input name="shipping_phone" type="tel" :label="__('Phone')" :value="auth()->user()->phone" required maxlength="30" />
                <x-ui.input name="shipping_city" :label="__('City')" required maxlength="100" />
                <x-ui.input name="shipping_address" :label="__('Address')" required maxlength="255" />
                <x-ui.textarea name="notes" :label="__('Notes (optional)')" maxlength="500" />

                <x-ui.button type="submit">{{ __('Place order') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.client>
