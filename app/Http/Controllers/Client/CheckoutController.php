<?php

namespace App\Http\Controllers\Client;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\CheckoutRequest;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// US-21: checkout with cash on delivery
class CheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $items = $request->user()->cartItems()
            ->with(['promotion' => fn ($query) => $query->withTrashed()])
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $subtotal = round($items->sum('line_total'), 2);
        $deliveryFee = (float) Setting::getValue('delivery_fee', 0);

        return view('client.checkout.create', compact('items', 'subtotal', 'deliveryFee'));
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $user = $request->user();

        $order = DB::transaction(function () use ($user, $request) {
            // Stops a double click from creating two orders
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $items = $user->cartItems()->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
            }

            // Lock the promotions so two customers cannot buy the last item
            $promotions = Promotion::visible()
                ->whereIn('id', $items->pluck('promotion_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];

            foreach ($items as $item) {
                $promotion = $promotions->get($item->promotion_id);

                if (! $promotion || $item->quantity > $promotion->stock_quantity) {
                    $title = Promotion::withTrashed()->find($item->promotion_id)?->title;

                    throw ValidationException::withMessages([
                        'cart' => __('":title" is expired or does not have enough stock. Please update your cart.', ['title' => $title]),
                    ]);
                }

                // Prices come from the database, not from the browser
                $lines[] = [
                    'promotion_id' => $promotion->id,
                    'vendor_id' => $promotion->vendor_id,
                    'title' => $promotion->title,
                    'unit_original_price' => $promotion->original_price,
                    'discount_percent' => $promotion->discount_percent,
                    'unit_price' => $promotion->sale_price,
                    'quantity' => $item->quantity,
                    'line_total' => round((float) $promotion->sale_price * $item->quantity, 2),
                ];
            }

            $subtotal = round(array_sum(array_column($lines, 'line_total')), 2);
            $deliveryFee = (float) Setting::getValue('delivery_fee', 0);

            $amounts = [
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'tax_amount' => 0,
                'total' => round($subtotal + $deliveryFee, 2),
            ];

            $order = Order::create([
                ...$request->validated(),
                ...$amounts,
                'order_number' => 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'client_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_method' => PaymentMethod::Cod,
                'payment_status' => PaymentStatus::Unpaid,
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
                $promotions->get($line['promotion_id'])->decrement('stock_quantity', $line['quantity']);
            }

            $order->invoice()->create([
                ...$amounts,
                'invoice_number' => 'INV-'.now()->format('Y').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                'issued_at' => now(),
            ]);

            $order->delivery()->create(['status' => DeliveryStatus::Pending]);

            $user->cartItems()->delete();

            return $order;
        });

        return redirect()->route('client.orders.index', ['order' => $order->id])
            ->with('success', __('Order :number was placed. Pay cash on delivery.', ['number' => $order->order_number]));
    }
}
