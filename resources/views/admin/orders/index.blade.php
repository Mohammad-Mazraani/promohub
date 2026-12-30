<x-layouts.admin :title="__('Orders & invoices')">
    @php
        $tabs = [
            'all' => __('All'),
            'unassigned' => __('Unassigned'),
            'pending' => __('Pending'),
            'shipped' => __('Shipped'),
            'delivered' => __('Delivered'),
            'cancelled' => __('Cancelled'),
        ];
        $statusTones = [
            'pending' => 'warning',
            'shipped' => 'primary',
            'delivered' => 'success',
            'cancelled' => 'danger',
        ];
        // The invoice page comes with US-23
        $hasInvoicePage = \Illuminate\Support\Facades\Route::has('client.invoices.show');
    @endphp

    <x-ui.page-header :title="__('Orders & invoices')" :subtitle="__('See every order and give each pending delivery to a delivery manager.')" />

    <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-end gap-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <x-ui.input name="q" :value="$search" :placeholder="__('Search by order number or client')" class="w-full sm:w-80" :label="__('Search')" />
        <x-ui.button type="submit" variant="secondary">{{ __('Search') }}</x-ui.button>
        @if ($search !== '')
            <x-ui.button variant="ghost" :href="route('admin.orders.index', ['tab' => $tab])">{{ __('Clear') }}</x-ui.button>
        @endif
    </form>

    <nav class="flex flex-wrap gap-2" aria-label="{{ __('Filter orders') }}">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.orders.index', array_filter(['tab' => $key, 'q' => $search])) }}"
               @if ($tab === $key) aria-current="page" @endif
               class="rounded-ui border px-3.5 py-2 text-sm font-semibold {{ $tab === $key ? 'border-primary bg-primary text-on-primary' : 'border-line bg-surface text-ink-2 hover:bg-surface-2' }}">
                {{ $label }} <span class="opacity-75">({{ $counts[$key] }})</span>
            </a>
        @endforeach
    </nav>

    @error('delivery_manager_id')
        <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
    @enderror

    @if ($deliveryManagers->isEmpty())
        <x-ui.alert tone="warning">
            {{ __('There is no active delivery manager yet.') }}
            <a href="{{ route('admin.users.delivery-managers.create') }}" class="font-semibold underline">{{ __('Add one') }}</a>
        </x-ui.alert>
    @endif

    @if ($orders->isEmpty())
        <x-ui.card>
            <p class="text-muted">{{ __('No orders found.') }}</p>
        </x-ui.card>
    @else
        <x-ui.table>
            <x-slot:head>
                <th scope="col">{{ __('Order') }}</th>
                <th scope="col">{{ __('Client') }}</th>
                <th scope="col">{{ __('Vendors') }}</th>
                <th scope="col">{{ __('Total') }}</th>
                <th scope="col">{{ __('Invoice') }}</th>
                <th scope="col">{{ __('Delivery') }}</th>
                <th scope="col">{{ __('Delivery manager') }}</th>
            </x-slot:head>

            @foreach ($orders as $order)
                @php
                    $delivery = $order->delivery;
                    $status = $delivery?->status->value ?? 'pending';
                    $manager = $delivery?->deliveryManager;
                @endphp
                <tr>
                    <td>
                        <div class="whitespace-nowrap font-semibold">{{ $order->order_number }}</div>
                        <div class="whitespace-nowrap text-xs text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</div>
                    </td>
                    <td>
                        <div>{{ $order->client->name }}</div>
                        <div class="text-xs text-muted">{{ $order->shipping_city }}</div>
                    </td>
                    <td>{{ $order->items->pluck('vendor.shop_name')->unique()->implode(', ') }}</td>
                    <td class="whitespace-nowrap font-semibold">${{ number_format((float) $order->total, 2) }}</td>
                    <td class="whitespace-nowrap">
                        @if ($order->invoice && $hasInvoicePage)
                            <a href="{{ route('client.invoices.show', $order->invoice) }}" class="font-semibold text-primary-strong hover:underline">{{ $order->invoice->invoice_number }}</a>
                        @else
                            {{ $order->invoice?->invoice_number ?? '—' }}
                        @endif
                    </td>
                    <td><x-ui.badge :tone="$statusTones[$status]">{{ $tabs[$status] }}</x-ui.badge></td>
                    <td>
                        @if ($manager)
                            <div class="font-semibold">{{ $manager->name }}</div>
                            @if ($delivery->assigned_at)
                                <div class="whitespace-nowrap text-xs text-muted">{{ __('Assigned :date', ['date' => $delivery->assigned_at->format('d/m/Y H:i')]) }}</div>
                            @endif
                        @elseif ($status !== 'pending')
                            <span class="text-muted">—</span>
                        @endif

                        @if ($delivery && $status === 'pending' && $deliveryManagers->isNotEmpty())
                            <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="flex items-center gap-2 {{ $manager ? 'mt-2' : '' }}">
                                @csrf @method('PATCH')
                                <select name="delivery_manager_id" required
                                        aria-label="{{ __('Delivery manager for order :number', ['number' => $order->order_number]) }}"
                                        class="h-10 w-44 rounded-ui border border-line bg-surface-2 px-3 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
                                    <option value="">{{ __('Choose…') }}</option>
                                    @foreach ($deliveryManagers as $deliveryManager)
                                        <option value="{{ $deliveryManager->id }}" @selected($manager?->id === $deliveryManager->id)>{{ $deliveryManager->name }}</option>
                                    @endforeach
                                </select>
                                <x-ui.button type="submit" size="sm" :variant="$manager ? 'secondary' : 'primary'">{{ $manager ? __('Change') : __('Assign') }}</x-ui.button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif

    {{ $orders->links() }}
</x-layouts.admin>
