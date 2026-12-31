<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PromotionStatus;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use App\Notifications\OrderStatusChanged;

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

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $clientId = $request->user()->id;

        // Customers can cancel only their own orders.
        abort_unless((int) $order->client_id === (int) $clientId, 404);

        $error = DB::transaction(function () use ($order, $clientId): ?string {

            // Lock the delivery first, matching the delivery workflow.
            $delivery = $order->delivery()
                ->lockForUpdate()
                ->first();

            if (! $delivery || $delivery->status !== DeliveryStatus::Pending) {
                return __('Only pending orders can be cancelled.');
            }

            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->where('client_id', $clientId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Pending) {
                return __('Only pending orders can be cancelled.');
            }

            // Calculate the stock to restore for each promotion.
            $quantities = $lockedOrder->items()
                ->get()
                ->groupBy('promotion_id')
                ->map(fn ($items) => $items->sum('quantity'));

            // Lock promotions before restoring their stock.
            $promotions = Promotion::withTrashed()
                ->whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($promotions->count() !== $quantities->count()) {
                return __('The order could not be cancelled because some promotions could not be found.');
            }

            foreach ($promotions as $promotion) {
                // promotions:expire marks a sold-out promotion as expired.
                // With stock again and time left, it can be sold again.
                $wasSoldOut = $promotion->stock_quantity === 0
                    && $promotion->status === PromotionStatus::Expired
                    && $promotion->end_date->isFuture();

                $promotion->increment(
                    'stock_quantity',
                    $quantities->get($promotion->id)
                );

                if ($wasSoldOut) {
                    $promotion->update(['status' => PromotionStatus::Active]);
                }
            }

            $cancelledAt = now();

            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => $cancelledAt,
            ]);

            $delivery->update([
                'status' => DeliveryStatus::Cancelled,
                'cancelled_at' => $cancelledAt,
            ]);

            return null;

        }, 3);

        if ($error !== null) {
            return redirect()
                ->route('client.orders.index', ['order' => $order->id])
                ->with('error', $error);
        }
        $order->client->notify((new OrderStatusChanged($order, DeliveryStatus::Cancelled))->locale($order->client->locale));

        return redirect()
            ->route('client.orders.index', ['order' => $order->id])
            ->with('success', __('Order :number was cancelled successfully.', [
                'number' => $order->order_number,
            ]));
    }
}
