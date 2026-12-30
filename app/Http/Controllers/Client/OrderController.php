<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request, ?string $order = null): View
    {
        $orders = Order::query()
            ->where('client_id', $request->user()->id)
            ->with('delivery')
            ->withCount('items')
            ->latest()
            ->orderByDesc('id')
            ->get();

        $selectedOrder = $order === null
            ? $orders->first()
            : $orders->firstWhere('id', (int) $order);

        if ($order !== null) {
            abort_if($selectedOrder === null, 404);
        }

        $selectedOrder?->load(['items.vendor', 'invoice']);

        $itemsByVendor = $selectedOrder
            ? $selectedOrder->items->groupBy('vendor_id')
            : collect();

        return view('client.orders.index', compact(
            'orders',
            'selectedOrder',
            'itemsByVendor'
        ));
    }
}
