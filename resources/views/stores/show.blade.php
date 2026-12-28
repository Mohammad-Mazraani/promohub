<x-layouts.public :title="$vendor->shop_name">
    <section class="mx-auto flex max-w-7xl flex-col gap-6 px-4 pb-6 pt-10 sm:px-8">
        <x-ui.card padding="p-6 sm:p-8">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
                <div class="h-24 w-24 shrink-0 overflow-hidden rounded-card border border-line bg-surface-2">
                    @if ($vendor->logo_path)
                        <img src="{{ Storage::url($vendor->logo_path) }}" alt="{{ __(':shop logo', ['shop' => $vendor->shop_name]) }}" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-primary-soft font-display text-3xl font-bold text-primary-strong">
                            {{ mb_strtoupper(mb_substr($vendor->shop_name, 0, 1)) }}
                        </div>
                    @endif
                </div>

                <div class="flex min-w-0 flex-1 flex-col gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-[32px] font-bold leading-tight tracking-tight">{{ $vendor->shop_name }}</h1>
                        <x-ui.badge tone="success"><x-ui.icon name="check" class="h-3.5 w-3.5" />{{ __('Verified shop') }}</x-ui.badge>
                    </div>

                    @if ($vendor->description)
                        <p class="max-w-3xl text-[15px] leading-relaxed text-ink-2">{{ $vendor->description }}</p>
                    @endif

                    <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-ink-2">
                        @if ($vendor->city || $vendor->address)
                            <div class="flex items-center gap-1.5">
                                <dt class="sr-only">{{ __('Address') }}</dt>
                                <x-ui.icon name="map-pin" class="h-4 w-4 text-muted" />
                                <dd>{{ collect([$vendor->address, $vendor->city])->filter()->implode(', ') }}</dd>
                            </div>
                        @endif
                        @if ($vendor->phone)
                            <div class="flex items-center gap-1.5">
                                <dt class="sr-only">{{ __('Phone') }}</dt>
                                <x-ui.icon name="phone" class="h-4 w-4 text-muted" />
                                <dd><a href="tel:{{ $vendor->phone }}" class="hover:text-primary-strong">{{ $vendor->phone }}</a></dd>
                            </div>
                        @endif
                        @if ($vendor->business_email)
                            <div class="flex items-center gap-1.5">
                                <dt class="sr-only">{{ __('Email') }}</dt>
                                <x-ui.icon name="mail" class="h-4 w-4 text-muted" />
                                <dd><a href="mailto:{{ $vendor->business_email }}" class="hover:text-primary-strong">{{ $vendor->business_email }}</a></dd>
                            </div>
                        @endif
                        @if ($vendor->approved_at)
                            <div class="flex items-center gap-1.5">
                                <dt class="sr-only">{{ __('Selling since') }}</dt>
                                <x-ui.icon name="clock" class="h-4 w-4 text-muted" />
                                <dd>{{ __('On PromoHub since :date', ['date' => $vendor->approved_at->format('M Y')]) }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </x-ui.card>
    </section>

    <section class="mx-auto flex max-w-7xl flex-col gap-5 px-4 pb-16 sm:px-8">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-[24px] font-bold tracking-tight">{{ __('Deals from this shop') }}</h2>
            <span class="text-sm text-muted">{{ trans_choice(':count deal|:count deals', $promotions->total(), ['count' => $promotions->total()]) }}</span>
        </div>

        @if ($promotions->isEmpty())
            <x-ui.card>
                <p class="text-muted">{{ __('This shop has no live deals right now. Check back soon.') }}</p>
            </x-ui.card>
        @else
            <div class="grid grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-4">
                @foreach ($promotions as $promotion)
                    <x-ui.promo-card :promotion="$promotion" />
                @endforeach
            </div>

            {{ $promotions->links() }}
        @endif
    </section>
</x-layouts.public>
