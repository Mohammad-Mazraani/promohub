<x-layouts.public :title="__('All deals')">

    <section class="mx-auto flex max-w-7xl flex-col gap-6 px-4 pb-16 pt-10 sm:px-8">

        <div>
            <h1 class="text-[32px] font-bold tracking-tight">
                {{ __('All deals') }}
            </h1>

            <p class="mt-2 text-muted">
                {{ __('Browse promotions from local vendors.') }}
            </p>
        </div>

        {{-- Catalogue filters --}}
        <x-ui.card>
            <form method="GET"
                  action="{{ route('catalogue.index') }}"
                  class="flex flex-col gap-5">

                {{-- Keep the header search when filters are applied --}}
                @if (! empty($filters['q']))
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

                    {{-- Category --}}
                    <x-ui.select name="category" :label="__('Category')">
                        <option value="">
                            {{ __('All categories') }}
                        </option>

                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}"
                                @selected(($filters['category'] ?? '') === $category->slug)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    {{-- Vendor --}}
                    <x-ui.select id="vendor" name="vendor" :label="__('Vendor')">                        <option value="">
                            {{ __('All vendors') }}
                        </option>

                        @foreach ($vendors as $vendor)
                            <option value="{{ $vendor->slug }}"
                                @selected(($filters['vendor'] ?? '') === $vendor->slug)>
                                {{ $vendor->shop_name }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    {{-- Minimum discount --}}
                    <x-ui.input
                        name="min_discount"
                        type="number"
                        :label="__('Minimum discount (%)')"
                        :value="$filters['min_discount'] ?? ''"
                        min="0"
                        max="100"
                        step="1"
                        placeholder="0"
                    />

                    {{-- Minimum price --}}
                    <x-ui.input
                        name="min_price"
                        type="number"
                        :label="__('Minimum price ($)')"
                        :value="$filters['min_price'] ?? ''"
                        min="0"
                        step="0.01"
                        placeholder="0.00"
                    />

                    {{-- Maximum price --}}
                    <x-ui.input
                        name="max_price"
                        type="number"
                        :label="__('Maximum price ($)')"
                        :value="$filters['max_price'] ?? ''"
                        min="0"
                        step="0.01"
                        placeholder="100.00"
                    />

                    {{-- Sorting --}}
                    <x-ui.select name="sort" :label="__('Sort by')">

                        <option value="newest"
                            @selected(($filters['sort'] ?? 'newest') === 'newest')>
                            {{ __('Newest') }}
                        </option>

                        <option value="discount"
                            @selected(($filters['sort'] ?? '') === 'discount')>
                            {{ __('Highest discount') }}
                        </option>

                        <option value="ending"
                            @selected(($filters['sort'] ?? '') === 'ending')>
                            {{ __('Ending soonest') }}
                        </option>

                        <option value="price"
                            @selected(($filters['sort'] ?? '') === 'price')>
                            {{ __('Lowest price') }}
                        </option>

                    </x-ui.select>

                </div>

                {{-- Filter actions --}}
                <div class="flex flex-wrap gap-3">

                    <x-ui.button type="submit">
                        {{ __('Apply filters') }}
                    </x-ui.button>

                    <x-ui.button
                        variant="secondary"
                        :href="route('catalogue.index')">
                        {{ __('Reset filters') }}
                    </x-ui.button>

                </div>

            </form>
        </x-ui.card>

        {{-- Results count --}}
        <p class="font-semibold text-ink-2">
            {{ __(':count promotions found', ['count' => $promotions->total()]) }}
            @if (! empty($filters['q']))
                {{ __('for ":search"', ['search' => $filters['q']]) }}
            @endif
        </p>

        {{-- Promotion results --}}
        @if ($promotions->isEmpty())

            <x-ui.card>
                <div class="flex flex-col items-center gap-4 py-8 text-center">

                    <x-ui.icon
                        name="tag"
                        class="h-10 w-10 text-muted"
                    />

                    <h2 class="text-lg font-semibold text-ink">
                        {{ __('No promotions found.') }}
                    </h2>

                    <p class="text-muted">
                        {{ __('Try changing or resetting your filters.') }}
                    </p>

                    <x-ui.button
                        variant="secondary"
                        :href="route('catalogue.index')">
                        {{ __('Clear filters') }}
                    </x-ui.button>

                </div>
            </x-ui.card>

        @else

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

                @foreach ($promotions as $promotion)
                    <x-ui.promo-card :promotion="$promotion" />
                @endforeach

            </div>

        @endif

        {{-- Pagination --}}
        @if ($promotions->hasPages())
            <div class="mt-4">
                {{ $promotions->links() }}
            </div>
        @endif

    </section>

</x-layouts.public>
