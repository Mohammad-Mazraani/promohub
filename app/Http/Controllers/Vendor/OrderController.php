<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\OrderFilterRequest;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(OrderFilterRequest $request): View
    {
        $vendor = $request->user()->vendor;
        abort_unless($vendor, 403);

        // Keeps only items that belong to this vendor
        $mine = fn ($query) => $query->whereHas('promotion',
            fn ($promotion) => $promotion->where('vendor_id', $vendor->id));

        $status = $request->validated('status');

        $orders = Order::whereHas('items', $mine)
            ->with(['items' => $mine, 'items.promotion', 'delivery'])
            ->when($status, fn ($query) => $query->whereHas('delivery',
                fn ($delivery) => $delivery->where('status', $status)))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $revenue = OrderItem::where($mine)
            ->whereHas('order', fn ($order) => $order
                ->where('status', '!=', OrderStatus::Cancelled)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]))
            ->sum(DB::raw('quantity * unit_price'));

        $statuses = DeliveryStatus::cases();

        return view('vendor.orders.index', compact('orders', 'revenue', 'statuses', 'status'));
    }
}
