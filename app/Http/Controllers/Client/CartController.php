<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreCartItemRequest;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\Client\UpdateCartItemRequest;
use App\Models\CartItem;
use Illuminate\Http\Request;
use App\Models\Setting;

class CartController extends Controller
{
    public function store(StoreCartItemRequest $request)
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $request) {
            User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $promotion = Promotion::visible()
                ->find($request->validated('promotion_id'));

            if (!$promotion) {
                throw ValidationException::withMessages([
                    'promotion_id' => __('This promotion is no longer available.'),
                ]);
            }

            $item = $user->cartItems()->firstOrNew([
                'promotion_id' => $promotion->id,
            ]);

            $quantity = ($item->exists ? $item->quantity : 0)
                + (int) $request->validated('quantity');

            if ($quantity > min($promotion->stock_quantity, 65535)) {
                throw ValidationException::withMessages([
                    'quantity' => __('The requested quantity exceeds the available stock.'),
                ]);
            }

            $item->quantity = $quantity;
            $item->save();
        });

        return back()->with('success', __('Promotion added to cart.'));
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem)
    {
        $user = $request->user();

        abort_unless((int) $cartItem->user_id === (int) $user->id, 403);

        DB::transaction(function () use ($user, $request, $cartItem) {
            User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $item = $user->cartItems()->findOrFail($cartItem->id);

            $promotion = Promotion::visible()
                ->find($item->promotion_id);

            if (!$promotion) {
                throw ValidationException::withMessages([
                    'quantity' => __('This promotion is no longer available.'),
                ]);
            }

            $quantity = (int) $request->validated('quantity');

            if ($quantity > $promotion->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('The requested quantity exceeds the available stock.'),
                ]);
            }

            $item->update([
                'quantity' => $quantity,
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Cart updated successfully.'),
            ]);
        }

        return back()->with('success', __('Cart updated successfully.'));
    }

    public function destroy(Request $request, CartItem $cartItem)
    {
        $user = $request->user();

        abort_unless((int) $cartItem->user_id === (int) $user->id, 403);

        DB::transaction(function () use ($user, $cartItem) {
            User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $user->cartItems()->findOrFail($cartItem->id)->delete();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Item removed from cart.'),
            ]);
        }

        return back()->with('success', __('Item removed from cart.'));
    }

    public function index(Request $request)
    {
        $items = $request->user()->cartItems()
            ->with([
                'promotion' => fn ($query) => $query
                    ->withTrashed()
                    ->with('vendor'),
            ])
            ->get();

        $visibleIds = Promotion::visible()
            ->whereIn('id', $items->pluck('promotion_id'))
            ->pluck('id');

        $groups = $items->groupBy('promotion.vendor_id')
            ->map(function ($vendorItems) use ($visibleIds) {
                $vendor = $vendorItems->first()->promotion->vendor;

                return [
                    'vendor_id' => $vendor->id,
                    'vendor_name' => $vendor->shop_name,
                    'subtotal' => round($vendorItems->sum('line_total'), 2),

                    'items' => $vendorItems->map(function ($item) use ($visibleIds) {
                        $promotion = $item->promotion;

                        return [
                            'id' => $item->id,
                            'promotion_id' => $promotion->id,
                            'title' => $promotion->title,
                            'slug' => $promotion->slug,
                            'image_path' => $promotion->image_path,
                            'quantity' => $item->quantity,
                            'sale_price' => (float) $promotion->sale_price,
                            'original_price' => (float) $promotion->original_price,
                            'discount_percent' => $promotion->discount_percent,
                            'ends_label' => $promotion->end_date->isPast()
                                ? __('Ended')
                                : __('Ends :when', [
                                    'when' => $promotion->end_date->diffForHumans(),
                                ]),
                            'stock_quantity' => min($promotion->stock_quantity, 65535),
                            'line_total' => $item->line_total,
                            'is_available' => $visibleIds->contains($promotion->id),
                        ];
                    })->values(),
                ];
            })->values();

        $subtotal = round($items->sum('line_total'), 2);

        $savings = round($items->sum(fn ($item) =>
            ((float) $item->promotion->original_price
            - (float) $item->promotion->sale_price)
            * $item->quantity
        ), 2);

        $deliveryFee = $items->isNotEmpty()
            ? (float) Setting::getValue('delivery_fee', 0)
            : 0;

        $cart = [
            'groups' => $groups,
            'subtotal' => $subtotal,
            'savings' => $savings,
            'delivery_fee' => $deliveryFee,
            'total' => round($subtotal + $deliveryFee, 2),
            'item_count' => $items->sum('quantity'),
            'can_checkout' => $items->isNotEmpty()
                && $items->every(fn ($item) =>
                    $visibleIds->contains($item->promotion_id)
                    && $item->quantity <= $item->promotion->stock_quantity
                ),
        ];

        if ($request->expectsJson()) {
            return response()->json($cart);
        }

        return view('client.cart.index', ['cart' => $cart]);
    }
}
