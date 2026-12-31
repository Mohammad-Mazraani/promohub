<?php

namespace App\Http\Controllers\Delivery;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Notifications\OrderStatusChanged;

// US-27: the delivery manager sees their deliveries and updates their status
// Allowed moves: Pending → Shipped → Delivered
class DeliveryController extends Controller
{
    private const TABS = [
        'todo' => [DeliveryStatus::Pending, DeliveryStatus::Shipped],
        'delivered' => [DeliveryStatus::Delivered],
        'cancelled' => [DeliveryStatus::Cancelled],
    ];

    public function index(Request $request): View
    {
        $tab = $request->query('tab');
        if (! is_string($tab) || ! array_key_exists($tab, self::TABS)) {
            $tab = 'todo';
        }

        // Only the deliveries assigned to this manager
        $user = $request->user();

        $counts = [];
        foreach (DeliveryStatus::cases() as $status) {
            $counts[$status->value] = $user->assignedDeliveries()->where('status', $status)->count();
        }

        $deliveries = $user->assignedDeliveries()
            ->whereIn('status', self::TABS[$tab])
            ->with(['order.items.vendor'])
            // To do: the oldest assignment first. History: the latest change first.
            ->when($tab === 'todo',
                fn ($query) => $query->orderBy('assigned_at')->orderBy('id'),
                fn ($query) => $query->latest('updated_at')->orderByDesc('id'))
            ->paginate(10)
            ->withQueryString();

        return view('delivery.dashboard', compact('deliveries', 'tab', 'counts'));
    }

    // Pending → Shipped
    public function ship(Request $request, Delivery $delivery): RedirectResponse
    {
        $moved = DB::transaction(function () use ($request, $delivery) {
            $delivery = $this->lockOwn($request, $delivery);

            if ($delivery->status !== DeliveryStatus::Pending
                || $delivery->order->status !== OrderStatus::Pending) {
                return false;
            }

            return $delivery->update([
                'status' => DeliveryStatus::Shipped,
                'shipped_at' => now(),
            ]);
        });
        if ($moved) {
            $client = $delivery->order->client;
            $client->notify((new OrderStatusChanged($delivery->order, DeliveryStatus::Shipped))->locale($client->locale));
        }

        return $moved
            ? back()->with('success', __('Order :number is on its way.', ['number' => $delivery->order->order_number]))
            : back()->with('error', __('Only pending deliveries can be shipped.'));
    }

    // Shipped → Delivered: the order is completed and the cash is collected
    public function deliver(Request $request, Delivery $delivery): RedirectResponse
    {
        $moved = DB::transaction(function () use ($request, $delivery) {
            $delivery = $this->lockOwn($request, $delivery);

            if ($delivery->status !== DeliveryStatus::Shipped) {
                return false;
            }

            $delivery->update([
                'status' => DeliveryStatus::Delivered,
                'delivered_at' => now(),
            ]);

            return $delivery->order->update([
                'status' => OrderStatus::Completed,
                'payment_status' => PaymentStatus::Paid,
            ]);
        });

        return $moved
            ? back()->with('success', __('Order :number was delivered and paid.', ['number' => $delivery->order->order_number]))
            : back()->with('error', __('Only shipped deliveries can be marked as delivered.'));
    }

    // Lock the row and read it again, so an order cannot be cancelled and shipped at the same moment
    private function lockOwn(Request $request, Delivery $delivery): Delivery
    {
        $locked = Delivery::query()->whereKey($delivery->id)->lockForUpdate()->firstOrFail();

        abort_unless($locked->delivery_manager_id === $request->user()->id, 403);

        return $locked;
    }
}
