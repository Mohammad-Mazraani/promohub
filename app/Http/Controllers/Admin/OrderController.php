<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignDeliveryRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// US-26: the admin sees all orders and assigns each delivery
class OrderController extends Controller
{
    private const TABS = ['all', 'unassigned', 'pending', 'shipped', 'delivered', 'cancelled'];

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'all';
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $base = Order::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('client', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"));
                });
            });

        $counts = [];
        foreach (self::TABS as $key) {
            $counts[$key] = $this->filter(clone $base, $key)->count();
        }

        $orders = $this->filter(clone $base, $tab)
            ->with(['client', 'items.vendor', 'invoice', 'delivery.deliveryManager'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $deliveryManagers = User::query()
            ->where('role', UserRole::Delivery)
            ->where('status', UserStatus::Active)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.orders.index', compact('orders', 'tab', 'search', 'counts', 'deliveryManagers'));
    }

    // Assign or change the delivery manager, only while the delivery is pending
    public function assign(AssignDeliveryRequest $request, Order $order): RedirectResponse
    {
        $managerId = $request->integer('delivery_manager_id');

        $assigned = DB::transaction(function () use ($request, $order, $managerId) {
            // Lock the delivery so it cannot be shipped or cancelled at the same moment
            $delivery = $order->delivery()->lockForUpdate()->firstOrFail();

            if ($delivery->status !== DeliveryStatus::Pending) {
                return false;
            }

            // Saving the same manager again keeps the first assignment time
            if ($delivery->delivery_manager_id !== $managerId) {
                $delivery->update([
                    'delivery_manager_id' => $managerId,
                    'assigned_by' => $request->user()->id,
                    'assigned_at' => now(),
                ]);
            }

            return true;
        });

        if (! $assigned) {
            return back()->with('error', __('Only pending deliveries can be assigned.'));
        }

        return back()->with('success', __('Order :number was assigned to :name.', [
            'number' => $order->order_number,
            'name' => User::find($managerId)->name,
        ]));
    }

    private function filter(Builder $query, string $tab): Builder
    {
        return match ($tab) {
            'all' => $query,
            'unassigned' => $query->whereHas('delivery', fn (Builder $q) => $q
                ->where('status', DeliveryStatus::Pending)
                ->whereNull('delivery_manager_id')),
            default => $query->whereHas('delivery', fn (Builder $q) => $q->where('status', $tab)),
        };
    }
}
