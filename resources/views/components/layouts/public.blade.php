@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body class="min-h-screen bg-canvas font-sans text-sm text-ink antialiased">
<div class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-ui focus:bg-surface focus:px-4 focus:py-2">{{ __('Skip to content') }}</a>

    <header class="border-b border-line bg-surface dark:bg-canvas">
        <div class="mx-auto flex min-h-[76px] max-w-7xl flex-wrap items-center gap-x-7 gap-y-4 px-4 py-3 sm:px-8">
            <x-ui.logo />

            <nav aria-label="{{ __('Main') }}" class="flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold">
                <a href="{{ route('catalogue.index') }}" class="text-ink-2 hover:text-ink">{{ __('Deals') }}</a>
                <a href="{{ route('home') }}#categories" class="text-ink-2 hover:text-ink">{{ __('Categories') }}</a>
                <a href="{{ route('catalogue.index') }}#vendor" class="text-ink-2 hover:text-ink">{{ __('Vendors') }}</a>
                <a href="{{ route('catalogue.index', ['sort' => 'ending']) }}" class="text-ink-2 hover:text-ink">{{ __('Ending soon') }}</a>
            </nav>

            <form role="search" method="GET" action="{{ route('catalogue.index') }}" class="relative min-w-0 flex-[1_1_280px]">
                <label for="site-search" class="sr-only">{{ __('Search') }}</label>
                <x-ui.icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-muted" />
                <input id="site-search" type="search" name="q" placeholder="{{ __('Search promotions, vendors…') }}" maxlength="100"
                       value="{{ request()->routeIs('catalogue.index') && is_string(request()->query('q')) ? request()->query('q') : '' }}"
                       class="h-11 w-full rounded-ui border border-line bg-surface-2 pe-3.5 ps-11 text-sm text-ink placeholder:text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
            </form>

            {{-- ms-auto: when the header wraps, the buttons stay on the right so the account menu opens inside the screen --}}
            <div class="ms-auto flex items-center gap-2.5">
                <x-ui.theme-toggle />
                @auth
                    @if (auth()->user()->isClient())
                        <a href="{{ route('cart.index') }}" aria-label="{{ __('Cart') }}" class="flex h-11 w-11 items-center justify-center rounded-ui border border-line bg-surface text-ink hover:bg-surface-2">
                            <x-ui.icon name="cart" class="h-[19px] w-[19px]" />
                        </a>
                    @endif
                    <x-ui.user-menu />
                @else
                    <x-ui.button variant="ghost" :href="route('login')">{{ __('Log in') }}</x-ui.button>
                    <x-ui.button :href="route('register')">{{ __('Sign up') }}</x-ui.button>
                @endauth
            </div>
        </div>
    </header>

    <main id="main" class="flex-1">
        @if (session('success') || session('error'))
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-8"><x-ui.flash /></div>
        @endif
        {{ $slot }}
    </main>

    <footer class="mt-auto border-t border-line bg-surface dark:bg-[#090B0F]">
        <div class="mx-auto flex max-w-7xl flex-wrap gap-10 px-4 pb-8 pt-12 sm:px-8">
            <div class="flex flex-[1_1_260px] flex-col gap-3">
                <x-ui.logo />
                <p class="max-w-[300px] text-muted">{{ __('Promotions from local vendors. One cart, one invoice, one delivery.') }}</p>
            </div>
            <div class="grid flex-[3_1_520px] grid-cols-[repeat(auto-fit,minmax(140px,1fr))] gap-6">
                <div class="flex flex-col gap-2.5">
                    <div class="text-[13px] font-bold">{{ __('Shop') }}</div>
                        <a href="{{ route('catalogue.index') }}" class="text-muted hover:text-ink">{{ __('All deals') }}</a>
                        <a href="{{ route('home') }}#categories" class="text-muted hover:text-ink">{{ __('Categories') }}</a>
                        <a href="{{ route('catalogue.index') }}#vendor" class="text-muted hover:text-ink">{{ __('Vendors') }}</a>
                        <a href="{{ route('catalogue.index', ['sort' => 'ending']) }}" class="text-muted hover:text-ink">{{ __('Ending soon') }}</a>
                    </div>
                <div class="flex flex-col gap-2.5">
                    <div class="text-[13px] font-bold">{{ __('Account') }}</div>
                    @if (! auth()->check() || auth()->user()->isClient())
                        <a href="{{ route('client.orders.index') }}" class="text-muted hover:text-ink">{{ __('My orders') }}</a>
                        <a href="{{ route('client.orders.index') }}" class="text-muted hover:text-ink">{{ __('Invoices') }}</a>
                        <a href="{{ route('client.orders.index') }}" class="text-muted hover:text-ink">{{ __('Track delivery') }}</a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="text-muted hover:text-ink">{{ __('Profile') }}</a>
                </div>
                <div class="flex flex-col gap-2.5">
                    <div class="text-[13px] font-bold">{{ __('Sell') }}</div>
                    <a href="{{ route('vendor.register') }}" class="text-muted hover:text-ink">{{ __('Become a vendor') }}</a>
                    <a href="{{ route('login') }}" class="text-muted hover:text-ink">{{ __('Vendor login') }}</a>
                </div>
                <div class="flex flex-col gap-2.5">
                    <div class="text-[13px] font-bold">{{ __('Help') }}</div>
                    <a href="#" class="text-muted hover:text-ink">{{ __('Delivery & COD') }}</a>
                    <a href="#" class="text-muted hover:text-ink">{{ __('Contact us') }}</a>
                </div>
            </div>
        </div>
        <div class="mx-auto flex max-w-7xl flex-wrap justify-between gap-3 border-t border-line px-4 pb-6 pt-4 text-[13px] text-muted sm:px-8">
            <span>© {{ date('Y') }} PromoHub</span>
            <span>English · العربية · Français</span>
        </div>
    </footer>
</div>
</body>
</html>
