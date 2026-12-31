
<x-layouts.client :title="__('Invoice')">

    <style>
        @media print {
            @page {
                size: A4;
                margin: 12mm;
            }

            body > div > header,
            body > div > footer,
            body > div > a,
            #main > div:not(#invoice-page),
            .invoice-no-print {
                display: none !important;
            }

            html,
            body,
            body > div,
            #main {
                display: block !important;
                min-height: 0 !important;
                background: white !important;
                color: black !important;
            }

            #invoice-page,
            #invoice-document {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                border: 0 !important;
                box-shadow: none !important;
            }

            #invoice-document,
            #invoice-document * {
                color: black !important;
                background: transparent !important;
                border-color: #cccccc !important;
                box-shadow: none !important;
            }

            #invoice-document .overflow-x-auto {
                overflow: visible !important;
            }

            #invoice-document table {
                width: 100% !important;
                min-width: 0 !important;
            }

            #invoice-document thead {
                display: table-header-group;
            }

            #invoice-document tr,
            .invoice-summary,
            .invoice-vendor-heading,
            .invoice-vendor-subtotal {
                break-inside: avoid;
            }

            .invoice-vendor-heading {
                break-after: avoid;
            }

            #invoice-document {
                font-size: 11px !important;
                line-height: 1.4 !important;
            }

            #invoice-document .space-y-8 > * + * {
                margin-top: 12px !important;
            }

            #invoice-document > * + * {
                margin-top: 12px !important;
            }

            #invoice-document .space-y-2 > * + *,
            #invoice-document .space-y-3 > * + *,
            #invoice-document .space-y-4 > * + * {
                margin-top: 4px !important;
            }

            #invoice-document .pb-6 {
                padding-bottom: 8px !important;
            }

            #invoice-document .pt-6,
            #invoice-document .pt-4 {
                padding-top: 8px !important;
            }

            #invoice-document .p-4,
            #invoice-document .p-3,
            #invoice-document .p-2 {
                padding: 6px !important;
            }

            #invoice-document table th,
            #invoice-document table td {
                padding: 6px !important;
                font-size: 10px !important;
            }

            #invoice-document .text-2xl {
                font-size: 20px !important;
            }

            #invoice-document .text-xl,
            #invoice-document .text-lg {
                font-size: 14px !important;
            }
        }
    </style>

    <div id="invoice-page"
         class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-8">

        {{-- Page heading and print action --}}
        <x-ui.page-header
            class="invoice-no-print"
            :title="__('Invoice')"
            :subtitle="__('View and print your order invoice.')"
        >
            <x-slot:actions>
                @if (auth()->user()->isAdmin())
                    <x-ui.button variant="secondary" :href="route('admin.orders.index')">
                        {{ __('Back to orders') }}
                    </x-ui.button>
                @else
                    <x-ui.button variant="secondary" :href="route('client.orders.index', ['order' => $invoice->order_id])">
                        {{ __('Back to order') }}
                    </x-ui.button>
                @endif
                <x-ui.button
                    type="button"
                    onclick="window.print()"
                >
                    {{ __('Print invoice') }}
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        <x-ui.card id="invoice-document" class="space-y-8">

            {{-- Invoice information --}}
            <div class="flex flex-wrap justify-between gap-6 border-b border-line pb-6">

                <div class="space-y-2">
                    <h2 class="text-2xl font-bold text-primary-strong">
                        {{ __('PromoHub') }}
                    </h2>

                    <p class="text-lg font-semibold text-ink">
                        {{ __('Invoice') }}
                    </p>

                    <p class="font-semibold text-ink">
                        {{ $invoice->invoice_number }}
                    </p>

                    <p class="text-muted">
                        {{ __('Issued on: :date', [
                            'date' => $invoice->issued_at->format('d M Y'),
                        ]) }}
                    </p>
                </div>

                <div class="space-y-2">
                    <p class="text-muted">
                        {{ __('Order number') }}
                    </p>

                    <p class="font-semibold text-ink">
                        {{ $invoice->order->order_number }}
                    </p>

                    <p class="text-muted">
                        {{ __('Payment method') }}
                    </p>

                    <p class="font-semibold text-ink">
                        {{ match ($invoice->order->payment_method) {
                            \App\Enums\PaymentMethod::Cod => __('Cash on delivery'),
                            \App\Enums\PaymentMethod::Online => __('Online payment'),
                        } }}
                    </p>

                    <p class="text-muted">
                        {{ __('Payment status') }}
                    </p>

                    @switch($invoice->order->payment_status)
                        @case(\App\Enums\PaymentStatus::Paid)
                            <span class="font-semibold text-success">
                                {{ __('Paid') }}
                            </span>
                            @break

                        @case(\App\Enums\PaymentStatus::Refunded)
                            <span class="font-semibold text-muted">
                                {{ __('Refunded') }}
                            </span>
                            @break

                        @default
                            <span class="font-semibold text-warning">
                                {{ __('Unpaid') }}
                            </span>
                    @endswitch
                </div>

            </div>

            {{-- Customer information --}}
            <div class="space-y-2 rounded-ui bg-surface-2 p-4">

                <h3 class="font-bold text-ink">
                    {{ __('Billed to') }}
                </h3>

                <p class="font-semibold text-ink">
                    {{ $invoice->order->shipping_name }}
                </p>

                <p class="text-ink-2">
                    {{ $invoice->order->shipping_phone }}
                </p>

                <p class="text-ink-2">
                    {{ $invoice->order->shipping_city }}
                </p>

                <p class="text-ink-2">
                    {{ $invoice->order->shipping_address }}
                </p>

            </div>

            {{-- Purchased items grouped by vendor --}}
            @foreach ($vendorBreakdown as $group)

                <section class="space-y-3">

                    <div class="invoice-vendor-heading rounded-ui bg-surface-2 p-3">
                        <h3 class="font-bold text-ink">
                            {{ $group['vendor']->shop_name }}
                        </h3>
                    </div>

                    <x-ui.table>
                        <x-slot:head>
                            <th scope="col">{{ __('Item') }}</th>
                            <th scope="col">{{ __('Original price') }}</th>
                            <th scope="col">{{ __('Discount') }}</th>
                            <th scope="col">{{ __('Price') }}</th>
                            <th scope="col">{{ __('Quantity') }}</th>
                            <th scope="col">{{ __('Amount') }}</th>
                        </x-slot:head>

                        @foreach ($group['items'] as $item)
                            <tr>
                                <td class="font-medium text-ink">
                                    {{ $item->title }}
                                </td>

                                <td class="text-muted">
                                    ${{ number_format((float) $item->unit_original_price, 2) }}
                                </td>

                                <td class="text-success">
                                    {{ $item->discount_percent }}%
                                </td>

                                <td class="text-ink">
                                    ${{ number_format((float) $item->unit_price, 2) }}
                                </td>

                                <td class="text-ink">
                                    {{ $item->quantity }}
                                </td>

                                <td class="font-semibold text-ink">
                                    ${{ number_format((float) $item->line_total, 2) }}
                                </td>
                            </tr>
                        @endforeach

                    </x-ui.table>

                    <div class="invoice-vendor-subtotal flex justify-end gap-4 p-2">
                        <span class="font-medium text-ink-2">
                            {{ __('Vendor subtotal') }}
                        </span>

                        <span class="font-bold text-ink">
                            ${{ number_format((float) $group['subtotal'], 2) }}
                        </span>
                    </div>

                </section>

            @endforeach

            {{-- Invoice totals --}}
            <div class="invoice-summary flex justify-end border-t border-line pt-6">

                <div class="w-full max-w-sm space-y-4">

                    <div class="flex justify-between gap-4">
                        <span class="text-muted">
                            {{ __('Subtotal') }}
                        </span>

                        <span class="font-medium text-ink">
                            ${{ number_format((float) $invoice->subtotal, 2) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4">
                        <span class="text-muted">
                            {{ __('Delivery fee') }}
                        </span>

                        <span class="font-medium text-ink">
                            ${{ number_format((float) $invoice->delivery_fee, 2) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4">
                        <span class="text-muted">
                            {{ __('Tax (0%)') }}
                        </span>

                        <span class="font-medium text-ink">
                            ${{ number_format((float) $invoice->tax_amount, 2) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4 border-t border-line pt-4">
                        <span class="text-lg font-bold text-ink">
                            {{ __('Total') }}
                        </span>

                        <span class="text-xl font-bold text-primary-strong">
                            ${{ number_format((float) $invoice->total, 2) }}
                        </span>
                    </div>

                </div>

            </div>

            <p class="border-t border-line pt-4 text-center text-muted">
                {{ __('Thank you for shopping with PromoHub.') }}
            </p>

        </x-ui.card>

    </div>

</x-layouts.client>
