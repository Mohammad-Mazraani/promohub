@php
    $browseUrl = Route::has('catalogue.index')
        ? route('catalogue.index')
        : url('/');

    $checkoutUrl = Route::has('checkout.create')
        ? route('checkout.create')
        : null;

    $cartConfig = [
        'indexUrl' => route('cart.index'),
        'updateUrl' => route('cart.update', ['cartItem' => '__ITEM__']),
        'destroyUrl' => route('cart.destroy', ['cartItem' => '__ITEM__']),
        'storageUrl' => asset('storage'),
        'csrfToken' => csrf_token(),
        'errorMessage' => __('Something went wrong. Please try again.'),
        'refreshError' => __('The cart could not be refreshed. Please reload the page.'),
    ];
@endphp

<x-layouts.client :title="__('Your cart')">

    <div
        x-data="promoHubCart(@js($cart), @js($cartConfig))"
        class="mx-auto max-w-7xl px-4 py-10 sm:px-8"
    >

        {{-- Page header --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl font-bold text-ink">
                    {{ __('Your cart') }}
                </h1>

                <p class="mt-1 text-sm text-muted">
                    {{ __('Items') }}: <span x-text="cart.item_count"></span>
                    ·
                    {{ __('Vendors') }}: <span x-text="cart.groups.length"></span>
                </p>
            </div>

            <a href="{{ $browseUrl }}"
               class="font-semibold text-primary-strong hover:underline">
                {{ __('Continue shopping') }}
            </a>
        </div>

        {{-- Feedback messages --}}
        <template x-if="error">
            <div role="alert"
                 class="mb-4 rounded-ui bg-danger-soft p-4 text-danger"
                 x-text="error">
            </div>
        </template>

        <template x-if="success">
            <div role="status"
                 class="mb-4 rounded-ui bg-success-soft p-4 text-success"
                 x-text="success">
            </div>
        </template>

        {{-- Empty cart --}}
        <template x-if="cart.groups.length === 0">
            <div class="rounded-card border border-line bg-surface p-12 text-center">
                <x-ui.icon name="cart" class="mx-auto mb-4 h-12 w-12 text-muted" />

                <h2 class="text-xl font-bold text-ink">
                    {{ __('Your cart is empty') }}
                </h2>

                <p class="mb-6 mt-2 text-muted">
                    {{ __('Add promotions from your favourite shops.') }}
                </p>

                <x-ui.button :href="$browseUrl">
                    {{ __('Browse deals') }}
                </x-ui.button>
            </div>
        </template>

        {{-- Cart content --}}
        <template x-if="cart.groups.length > 0">
            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">

                {{-- Vendor groups --}}
                <div class="space-y-4">

                    <template x-for="group in cart.groups"
                              :key="group.vendor_id">

                        <section class="overflow-hidden rounded-card border border-line bg-surface shadow-sm">

                            {{-- Vendor header --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line p-5">

                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-ui bg-primary-soft font-bold text-primary-strong"
                                         x-text="initials(group.vendor_name)">
                                    </div>

                                    <h2 class="font-semibold text-ink"
                                        x-text="group.vendor_name">
                                    </h2>
                                </div>

                                <div class="text-sm text-muted">
                                    {{ __('Vendor subtotal') }}

                                    <strong class="text-ink"
                                            x-text="money(group.subtotal)">
                                    </strong>
                                </div>

                            </div>

                            {{-- Items --}}
                            <div class="divide-y divide-line">

                                <template x-for="item in group.items"
                                          :key="item.id">

                                    <div class="flex flex-wrap items-center gap-4 p-5">

                                        {{-- Promotion image --}}
                                        <div class="h-20 w-20 shrink-0 overflow-hidden rounded-ui bg-primary-soft">

                                            <template x-if="item.image_path">
                                                <img
                                                    :src="config.storageUrl + '/' + item.image_path"
                                                    alt=""
                                                    class="h-full w-full object-cover"
                                                >
                                            </template>

                                            <template x-if="!item.image_path">
                                                <div class="flex h-full items-center justify-center text-primary-strong">
                                                    <x-ui.icon name="tag" class="h-8 w-8" />
                                                </div>
                                            </template>

                                        </div>

                                        {{-- Promotion details --}}
                                        <div class="min-w-[140px] flex-1">

                                            <h3 class="font-semibold text-ink"
                                                x-text="item.title">
                                            </h3>

                                            <div class="mt-1 flex flex-wrap items-center gap-2">

                                                <span class="font-bold text-ink"
                                                      x-text="money(item.sale_price)">
                                                </span>

                                                <span class="text-xs text-muted line-through"
                                                      x-text="money(item.original_price)">
                                                </span>

                                                <span class="rounded-ui bg-warning-soft px-2 py-1 text-xs font-semibold text-warning"
                                                      x-text="'-' + item.discount_percent + '%'">
                                                </span>

                                            </div>

                                            <div class="mt-2 flex flex-wrap gap-1 text-xs text-muted">
                                                <span x-text="item.ends_label"></span>
                                                <span>·</span>
                                                <span x-text="item.stock_quantity"></span>
                                                <span>{{ __('in stock') }}</span>
                                            </div>

                                            <p x-show="!item.is_available"
                                               class="mt-2 text-xs font-semibold text-danger">
                                                {{ __('This promotion is no longer available.') }}
                                            </p>

                                            <p x-show="item.is_available && item.quantity > item.stock_quantity"
                                               class="mt-2 text-xs text-warning">
                                                {{ __('Please reduce the quantity.') }}
                                            </p>

                                        </div>

                                        {{-- Quantity controls --}}
                                        <div class="inline-flex items-center overflow-hidden rounded-ui border border-line">

                                            <button
                                                type="button"
                                                aria-label="{{ __('Decrease quantity') }}"
                                                @click="changeQuantity(item, -1)"
                                                :disabled="busy || !item.is_available || item.quantity <= 1"
                                                class="h-9 w-9 text-ink hover:bg-surface-2 disabled:opacity-40"
                                            >
                                                −
                                            </button>

                                            <span class="min-w-[32px] text-center font-semibold"
                                                  x-text="item.quantity">
                                            </span>

                                            <button
                                                type="button"
                                                aria-label="{{ __('Increase quantity') }}"
                                                @click="changeQuantity(item, 1)"
                                                :disabled="busy || !item.is_available || item.quantity >= item.stock_quantity"
                                                class="h-9 w-9 text-ink hover:bg-surface-2 disabled:opacity-40"
                                            >
                                                +
                                            </button>

                                        </div>

                                        {{-- Item total --}}
                                        <div class="min-w-[75px] text-end font-bold text-ink"
                                             x-text="money(item.line_total)">
                                        </div>

                                        {{-- Remove --}}
                                        <button
                                            type="button"
                                            @click="removeItem(item)"
                                            :disabled="busy"
                                            class="text-xs font-semibold text-danger hover:underline disabled:opacity-40"
                                        >
                                            {{ __('Remove') }}
                                        </button>

                                    </div>

                                </template>

                            </div>

                        </section>

                    </template>

                </div>

                {{-- Order summary --}}
                <aside class="rounded-card border border-line bg-surface p-6 shadow-sm lg:sticky lg:top-6">

                    <h2 class="mb-5 text-lg font-bold text-ink">
                        {{ __('Order summary') }}
                    </h2>

                    <div class="space-y-4 text-sm">

                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('Subtotal') }}</span>
                            <span class="font-semibold"
                                  x-text="money(cart.subtotal)">
                            </span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('You save') }}</span>
                            <span class="font-semibold text-success"
                                  x-text="money(cart.savings)">
                            </span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('Delivery fee') }}</span>
                            <span class="font-semibold"
                                  x-text="money(cart.delivery_fee)">
                            </span>
                        </div>

                    </div>

                    <div class="my-5 border-t border-line"></div>

                    <div class="mb-5 flex items-center justify-between">
                        <span class="font-bold text-ink">{{ __('Total') }}</span>

                        <span class="font-display text-2xl font-bold text-ink"
                              x-text="money(cart.total)">
                        </span>
                    </div>

                    {{-- Checkout --}}
                    @if ($checkoutUrl)

                        <x-ui.button
                            :href="$checkoutUrl"
                            class="w-full"
                            x-show="cart.can_checkout && !busy"
                        >
                            {{ __('Proceed to checkout') }}
                        </x-ui.button>

                        <x-ui.button
                            class="w-full"
                            disabled
                            x-show="!cart.can_checkout || busy"
                        >
                            {{ __('Proceed to checkout') }}
                        </x-ui.button>

                    @else

                        <x-ui.button class="w-full" disabled>
                            {{ __('Proceed to checkout') }}
                        </x-ui.button>

                    @endif

                    <p x-show="!cart.can_checkout"
                       class="mt-3 text-xs text-danger">
                        {{ __('Please remove unavailable items or adjust their quantities before checkout.') }}
                    </p>

                    <div class="mt-4 rounded-ui bg-surface-2 p-3 text-xs leading-relaxed text-muted">
                        {{ __('One order, one invoice and one delivery, even when shopping from multiple vendors. Pay cash on delivery.') }}
                    </div>

                </aside>

            </div>
        </template>

    </div>

    <script>
        window.promoHubCart = function (initialCart, config) {
            return {
                cart: initialCart,
                config: config,
                busy: false,
                error: '',
                success: '',

                money(value) {
                    return '$' + Number(value).toFixed(2);
                },

                initials(name) {
                    return name.trim()
                        .split(/\s+/)
                        .slice(0, 2)
                        .map(word => word.charAt(0))
                        .join('')
                        .toUpperCase();
                },

                async changeQuantity(item, change) {
                    let quantity = item.quantity + change;

                    if (change < 0) {
                        quantity = Math.min(quantity, item.stock_quantity);
                    }

                    if (
                        this.busy ||
                        !item.is_available ||
                        quantity < 1 ||
                        quantity > item.stock_quantity
                    ) {
                        return;
                    }

                    await this.mutate(
                        this.config.updateUrl.replace('__ITEM__', item.id),
                        'PATCH',
                        { quantity: quantity }
                    );
                },

                async removeItem(item) {
                    if (this.busy) return;

                    await this.mutate(
                        this.config.destroyUrl.replace('__ITEM__', item.id),
                        'DELETE'
                    );
                },

                async mutate(url, method, data = null) {
                    this.busy = true;
                    this.error = '';
                    this.success = '';

                    let changed = false;

                    try {
                        const response = await fetch(url, {
                            method: method,

                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.config.csrfToken,
                            },

                            body: data ? JSON.stringify(data) : undefined,
                        });

                        const result = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            const errors = Object.values(result.errors || {}).flat();

                            throw new Error(
                                response.status === 422
                                    ? (errors[0] || this.config.errorMessage)
                                    : this.config.errorMessage
                            );
                        }

                        changed = true;

                        const refreshed = await fetch(this.config.indexUrl, {
                            headers: {
                                'Accept': 'application/json',
                            },
                            cache: 'no-store',
                        });

                        if (!refreshed.ok) {
                            throw new Error(this.config.refreshError);
                        }

                        this.cart = await refreshed.json();
                        this.success = result.message || '';

                    } catch (error) {
                        this.error = changed
                            ? this.config.refreshError
                            : this.config.errorMessage;

                        if (!changed && error.message) {
                            this.error = error.message;
                        }
                    } finally {
                        this.busy = false;
                    }
                }
            };
        };
    </script>

</x-layouts.client>
