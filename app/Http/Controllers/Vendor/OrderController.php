<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\OrderFilterRequest;
use App\Models\Order;
use Illuminate\View\View;

// US-25: the vendor sees orders that include their promotions
class OrderController extends Controller
{
    public function index(OrderFilterRequest $request): View
    {
        $vendor = $request->user()->vendor;
        abort_unless($vendor, 403);

        // Keeps only items that belong to this vendor
        $mine = fn ($query) => $query->where('vendor_id', $vendor->id);

        $status = $request->validated('status');

        $orders = Order::whereHas('items', $mine)
            ->with(['items' => $mine, 'delivery'])
            ->when($status, fn ($query) => $query->whereHas('delivery',
                fn ($delivery) => $delivery->where('status', $status)))
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $revenue = $vendor->orderItems()->deliveredThisMonth()->sum('line_total');

        $statuses = DeliveryStatus::cases();

        return view('vendor.orders.index', compact('orders', 'revenue', 'statuses', 'status'));
    }
}
