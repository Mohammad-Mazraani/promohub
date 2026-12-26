<x-layouts.vendor :title="__('My promotions')">

    <x-ui.page-header :title="__('My promotions')">
        @if ($vendor->isApproved())
            <x-slot:actions>
                <x-ui.button :href="route('vendor.promotions.create')">
                    {{ __('Create promotion') }}
                </x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    {{-- Filter tabs --}}
    @php
        $tabs = [
            'all' => __('All'),
            'active' => __('Active'),
            'scheduled' => __('Scheduled'),
            'expired' => __('Expired'),
        ];
    @endphp

    <div class="flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('vendor.promotions.index', ['status' => $key]) }}"
                @class([
                    'rounded-ui px-4 py-2 text-sm font-semibold',
                    'bg-primary-soft text-primary-strong' => $tab === $key,
                    'bg-surface text-ink-2' => $tab !== $key,
                ])>
                {{ $label }} ({{ $counts[$key] }})
            </a>
        @endforeach
    </div>

    {{-- Promotions table --}}
    <x-ui.table>

        <x-slot:head>
            <th>{{ __('Promotion') }}</th>
            <th>{{ __('Price') }}</th>
            <th>{{ __('Discount') }}</th>
            <th>{{ __('Stock') }}</th>
            <th>{{ __('Dates') }}</th>
            <th>{{ __('Status') }}</th>
            <th>{{ __('Actions') }}</th>
        </x-slot:head>

        @forelse ($promotions as $promotion)

            @php
                $storedStatus = $promotion->status->value;

                $displayStatus = match (true) {
                    in_array($storedStatus, ['draft', 'blocked'], true)
                        => $storedStatus,

                    $promotion->stock_quantity === 0
                        => 'sold_out',

                    $storedStatus === 'expired' || $promotion->end_date->lte($now)
                        => 'expired',

                    $storedStatus === 'active' && $promotion->start_date->gt($now)
                        => 'scheduled',

                    default => $storedStatus,
                };

                [$statusLabel, $tone] = match ($displayStatus) {
                    'active' => [__('Active'), 'success'],
                    'scheduled' => [__('Scheduled'), 'primary'],
                    'expired' => [__('Expired'), 'danger'],
                    'sold_out' => [__('Sold out'), 'warning'],
                    'draft' => [__('Draft'), 'neutral'],
                    'blocked' => [__('Blocked'), 'danger'],
                    default => [__('Inactive'), 'neutral'],
                };
            @endphp

            <tr>

                <td>
                    <div class="flex items-center gap-3">

                        @if ($promotion->image_path)
                            <img
                                src="{{ asset('storage/'.$promotion->image_path) }}"
                                alt="{{ $promotion->title }}"
                                class="h-12 w-12 shrink-0 rounded-ui object-cover"
                            >
                        @else
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-ui bg-surface-2">
                                <x-ui.icon name="tag" />
                            </div>
                        @endif

                        <div>
                            <p class="font-semibold text-ink">
                                {{ $promotion->title }}
                            </p>

                            <p class="text-xs text-muted">
                                {{ $promotion->category->name }}
                            </p>
                        </div>

                    </div>
                </td>

                <td>
                    <p class="text-xs text-muted line-through">
                        {{ $promotion->original_price }}
                    </p>

                    <p class="font-semibold text-ink">
                        {{ $promotion->sale_price }}
                    </p>
                </td>

                <td>
                    {{ $promotion->discount_percent }}%
                </td>

                <td>
                    {{ $promotion->stock_quantity }}
                </td>

                <td>
                    <p>{{ $promotion->start_date->format('d/m/Y') }}</p>
                    <p class="text-muted">
                        {{ $promotion->end_date->format('d/m/Y') }}
                    </p>
                </td>

                <td>
                    <x-ui.badge :tone="$tone">
                        {{ $statusLabel }}
                    </x-ui.badge>
                </td>

                <td>
                    @if ($vendor->isApproved())
                        <div class="flex flex-wrap items-center gap-2">

                            @if ($storedStatus !== 'blocked')
                                <x-ui.button
                                    variant="secondary"
                                    size="sm"
                                    :href="route('vendor.promotions.edit', $promotion)"
                                >
                                    {{ __('Edit') }}
                                </x-ui.button>
                            @endif

                            <form
                                action="{{ route('vendor.promotions.destroy', $promotion) }}"
                                method="POST"
                                onsubmit="return confirm(@js(__('Are you sure you want to delete this promotion?')))"
                            >
                                @csrf
                                @method('DELETE')

                                <x-ui.button
                                    type="submit"
                                    variant="ghost"
                                    size="sm"
                                    class="!bg-danger-soft !text-danger hover:opacity-80"
                                >
                                    {{ __('Delete') }}
                                </x-ui.button>

                            </form>

                        </div>
                    @else
                        —
                    @endif
                </td>

            </tr>

        @empty

            <tr>
                <td colspan="7" class="py-10 text-center text-muted">
                    {{ __('No promotions found.') }}
                </td>
            </tr>

        @endforelse

    </x-ui.table>

    {{ $promotions->links() }}

</x-layouts.vendor>
