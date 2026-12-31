<x-layouts.public :title="__('Help')">
    <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 pb-16 pt-10 sm:px-8">
        <x-ui.page-header :title="__('Help')" :subtitle="__('How delivery and payment work, and who to contact.')" />

        <x-ui.card id="delivery" class="scroll-mt-6" :title="__('Delivery & cash on delivery')">
            <ul class="flex list-disc flex-col gap-2 ps-5 text-ink-2">
                <li>{{ __('You can buy from several shops in one order. You get one invoice and one delivery.') }}</li>
                <li>{{ __('The delivery fee is $:fee per order, whatever the number of shops.', ['fee' => number_format((float) \App\Models\Setting::getValue('delivery_fee', 0), 2)]) }}</li>
                <li>{{ __('You pay in cash when you receive your order. There is no online payment.') }}</li>
                <li>{{ __('Follow your order in My orders: placed, shipped, then delivered.') }}</li>
                <li>{{ __('You can cancel an order until it is shipped.') }}</li>
            </ul>
        </x-ui.card>

        <x-ui.card id="contact" class="scroll-mt-6" :title="__('Contact us')">
            <p class="text-ink-2">{{ __('For a question about an item, contact the shop directly. Open the shop page from the deal to see its contact details.') }}</p>
            <div class="mt-4">
                <x-ui.button variant="secondary" :href="route('catalogue.index')">{{ __('Browse deals') }}</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layouts.public>
