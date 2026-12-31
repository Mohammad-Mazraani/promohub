<x-layouts.admin :title="__('Admin dashboard')">
    <x-ui.page-header :title="__('Platform overview')" :subtitle="__('Welcome, :name', ['name' => auth()->user()->name])" />

    @php
        $pendingVendors = \App\Models\Vendor::where('status', 'pending')->count();
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="__('Users')" :value="\App\Models\User::count()" icon="users" />
        <x-ui.stat :label="__('Approved vendors')" :value="\App\Models\Vendor::where('status', 'approved')->count()" icon="store"
                   :hint="$pendingVendors ? __(':count waiting for approval', ['count' => $pendingVendors]) : null" hint-tone="warning" />
        <x-ui.stat :label="__('Live promotions')" :value="\App\Models\Promotion::visible()->count()" icon="tag" />
        <x-ui.stat :label="__('Orders')" :value="\App\Models\Order::count()" icon="package" />
    </div>

    {{-- US-29: sales report --}}
    <x-ui.card :title="__('Sales this month')">
        <p class="-mt-2 mb-4 text-sm text-muted">{{ __('All shops, delivered orders only, without the delivery fee.') }}</p>

        <x-ui.table>
            <x-slot:head>
                <th scope="col">{{ __('Sales') }}</th>
                <th scope="col">{{ __('Orders') }}</th>
                <th scope="col">{{ __('Items') }}</th>
            </x-slot:head>
            <tr>
                <td class="font-semibold">${{ number_format($report['revenue'], 2) }}</td>
                <td>{{ $report['orders'] }}</td>
                <td>{{ $report['items'] }}</td>
            </tr>
        </x-ui.table>
    </x-ui.card>

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <x-ui.card class="min-w-0" :title="__('Best vendors')">
            @if ($report['bestVendors']->isEmpty())
                <p class="text-muted">{{ __('No delivered orders this month yet.') }}</p>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th scope="col">{{ __('Shop') }}</th>
                        <th scope="col">{{ __('Orders') }}</th>
                        <th scope="col">{{ __('Sold') }}</th>
                        <th scope="col">{{ __('Sales') }}</th>
                    </x-slot:head>
                    @foreach ($report['bestVendors'] as $row)
                        <tr>
                            <td class="font-medium">{{ $row->vendor->shop_name }}</td>
                            <td>{{ $row->orders_count }}</td>
                            <td>{{ $row->sold }}</td>
                            <td class="font-semibold">${{ number_format((float) $row->revenue, 2) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>

        <x-ui.card class="min-w-0" :title="__('Top promotions')">
            @if ($report['topPromotions']->isEmpty())
                <p class="text-muted">{{ __('No delivered orders this month yet.') }}</p>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th scope="col">{{ __('Promotion') }}</th>
                        <th scope="col">{{ __('Shop') }}</th>
                        <th scope="col">{{ __('Sold') }}</th>
                        <th scope="col">{{ __('Sales') }}</th>
                    </x-slot:head>
                    @foreach ($report['topPromotions'] as $row)
                        <tr>
                            <td class="font-medium">{{ $row->title }}</td>
                            <td class="text-muted">{{ $row->vendor->shop_name }}</td>
                            <td>{{ $row->sold }}</td>
                            <td class="font-semibold">${{ number_format((float) $row->revenue, 2) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>
</x-layouts.admin>
