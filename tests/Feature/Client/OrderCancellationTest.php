<?php

namespace Tests\Feature\Client;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PromotionStatus;
use App\Models\Category;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

// US-24: Customer cancels a pending order
class OrderCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function client(): User
    {
        /** @var User $user */
        $user = User::factory()->create(['role' => 'client']);

        return $user;
    }

    private function promotion(array $changes = []): Promotion
    {
        /** @var User $vendorUser */
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $vendor = Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Test Shop',
            'slug' => 'shop-'.$vendorUser->id,
            'status' => 'approved',
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'food'],
            [
                'name_en' => 'Food',
                'name_ar' => 'Food',
                'name_fr' => 'Food',
            ]
        );

        return Promotion::create(array_merge([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'title' => 'Test Deal',
            'slug' => 'deal-'.$vendor->id,
            'description' => 'Test promotion',
            'original_price' => 100,
            'discount_percent' => 20,
            'stock_quantity' => 5,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'status' => PromotionStatus::Active,
        ], $changes));
    }

    private function checkout(User $client, array $items): Order
    {
        foreach ($items as [$promotion, $quantity]) {
            $client->cartItems()->create([
                'promotion_id' => $promotion->id,
                'quantity' => $quantity,
            ]);
        }

        $this->actingAs($client)
            ->post(route('checkout.store'), [
                'shipping_name' => 'Test Client',
                'shipping_phone' => '70123456',
                'shipping_city' => 'Beirut',
                'shipping_address' => 'Main Street 1',
            ])
            ->assertSessionHas('success');

        return Order::where('client_id', $client->id)
            ->latest()
            ->orderByDesc('id')
            ->firstOrFail();
    }

    private function cancel(User $client, Order $order): TestResponse
    {
        return $this->actingAs($client)
            ->patch(route('client.orders.cancel', ['order' => $order->id]));
    }

    public function test_guests_cannot_cancel_orders(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();
        $order = $this->checkout($client, [[$promotion, 1]]);

        $this->app['auth']->forgetGuards();

        $this->patch(route('client.orders.cancel', ['order' => $order->id]))
            ->assertRedirect(route('login'));
    }

    public function test_other_roles_cannot_cancel_orders(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();
        $order = $this->checkout($client, [[$promotion, 1]]);

        foreach (['admin', 'vendor', 'delivery'] as $role) {
            /** @var User $user */
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->patch(route('client.orders.cancel', ['order' => $order->id]))
                ->assertForbidden();
        }
    }

    public function test_customer_cannot_cancel_another_customers_order(): void
    {
        $owner = $this->client();
        $other = $this->client();
        $promotion = $this->promotion();

        $order = $this->checkout($owner, [[$promotion, 1]]);

        $this->cancel($other, $order)->assertNotFound();

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(4, $promotion->refresh()->stock_quantity);
    }

    public function test_pending_order_displays_cancel_button(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();
        $order = $this->checkout($client, [[$promotion, 1]]);

        $this->get(route('client.orders.index', ['order' => $order->id]))
            ->assertOk()
            ->assertSee('Cancel order');
    }

    public function test_cancellation_restores_stock_and_updates_both_statuses(): void
    {
        $client = $this->client();

        $first = $this->promotion(['stock_quantity' => 5]);
        $second = $this->promotion(['stock_quantity' => 4]);

        $order = $this->checkout($client, [
            [$first, 2],
            [$second, 3],
        ]);

        $this->assertSame(3, $first->refresh()->stock_quantity);
        $this->assertSame(1, $second->refresh()->stock_quantity);

        $this->cancel($client, $order)
            ->assertRedirect(route('client.orders.index', ['order' => $order->id]))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(DeliveryStatus::Cancelled, $order->delivery->status);

        $this->assertNotNull($order->cancelled_at);
        $this->assertNotNull($order->delivery->cancelled_at);

        $this->assertTrue(
            $order->cancelled_at->equalTo($order->delivery->cancelled_at)
        );

        $this->assertSame(5, $first->refresh()->stock_quantity);
        $this->assertSame(4, $second->refresh()->stock_quantity);

        $this->get(route('client.orders.index', ['order' => $order->id]))
            ->assertOk()
            ->assertSee('Order cancelled')
            ->assertDontSee('Cancel order');
    }

    public function test_order_cannot_be_cancelled_twice(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();

        $order = $this->checkout($client, [[$promotion, 2]]);

        $this->cancel($client, $order)
            ->assertSessionHas('success');

        $this->cancel($client, $order)
            ->assertSessionHas('error');

        $this->assertSame(5, $promotion->refresh()->stock_quantity);
    }

    public function test_shipped_order_cannot_be_cancelled(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();
        $order = $this->checkout($client, [[$promotion, 1]]);

        $order->delivery->update([
            'status' => DeliveryStatus::Shipped,
            'shipped_at' => now(),
        ]);

        $this->get(route('client.orders.index', ['order' => $order->id]))
            ->assertOk()
            ->assertDontSee('Cancel order');

        $this->cancel($client, $order)
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(DeliveryStatus::Shipped, $order->delivery->status);
        $this->assertSame(4, $promotion->refresh()->stock_quantity);
    }

    public function test_delivered_order_cannot_be_cancelled(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();
        $order = $this->checkout($client, [[$promotion, 1]]);

        $order->update([
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
        ]);

        $order->delivery->update([
            'status' => DeliveryStatus::Delivered,
            'shipped_at' => now()->subHour(),
            'delivered_at' => now(),
        ]);

        $this->get(route('client.orders.index', ['order' => $order->id]))
            ->assertOk()
            ->assertDontSee('Cancel order');

        $this->cancel($client, $order)
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Completed, $order->refresh()->status);
        $this->assertSame(DeliveryStatus::Delivered, $order->delivery->status);
        $this->assertSame(4, $promotion->refresh()->stock_quantity);
    }

    public function test_order_without_delivery_cannot_be_cancelled(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();
        $order = $this->checkout($client, [[$promotion, 1]]);

        $order->delivery()->delete();

        $this->get(route('client.orders.index', ['order' => $order->id]))
            ->assertOk()
            ->assertDontSee('Cancel order');

        $this->cancel($client, $order)
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(4, $promotion->refresh()->stock_quantity);
    }

    public function test_sold_out_promotion_becomes_visible_again(): void
    {
        $client = $this->client();
        $promotion = $this->promotion(['stock_quantity' => 2]);

        $order = $this->checkout($client, [[$promotion, 2]]);

        $this->assertSame(0, $promotion->refresh()->stock_quantity);

        $this->assertFalse(
            Promotion::visible()->whereKey($promotion->id)->exists()
        );

        $this->cancel($client, $order)
            ->assertSessionHas('success');

        $this->assertSame(2, $promotion->refresh()->stock_quantity);
        $this->assertSame(PromotionStatus::Active, $promotion->status);

        $this->assertTrue(
            Promotion::visible()->whereKey($promotion->id)->exists()
        );
    }

    public function test_promotion_expired_by_the_scheduler_for_no_stock_is_active_again(): void
    {
        $client = $this->client();
        $promotion = $this->promotion(['stock_quantity' => 2]);
        $order = $this->checkout($client, [[$promotion, 2]]);

        $this->artisan('promotions:expire')->assertSuccessful();
        $this->assertSame(PromotionStatus::Expired, $promotion->refresh()->status);

        $this->cancel($client, $order)->assertSessionHas('success');

        $this->assertSame(2, $promotion->refresh()->stock_quantity);
        $this->assertSame(PromotionStatus::Active, $promotion->status);
        $this->assertTrue(Promotion::visible()->whereKey($promotion->id)->exists());
    }

    public function test_promotion_expired_by_its_end_date_stays_expired(): void
    {
        $client = $this->client();
        $promotion = $this->promotion(['stock_quantity' => 2]);
        $order = $this->checkout($client, [[$promotion, 2]]);

        $promotion->update(['end_date' => now()->subMinute()]);
        $this->artisan('promotions:expire')->assertSuccessful();

        $this->cancel($client, $order)->assertSessionHas('success');

        $this->assertSame(2, $promotion->refresh()->stock_quantity);
        $this->assertSame(PromotionStatus::Expired, $promotion->status);
    }

    public function test_ended_promotion_remains_hidden_after_stock_restoration(): void
    {
        $client = $this->client();
        $promotion = $this->promotion(['stock_quantity' => 2]);

        $order = $this->checkout($client, [[$promotion, 2]]);

        $promotion->update(['end_date' => now()->subMinute()]);

        $this->cancel($client, $order)
            ->assertSessionHas('success');

        $this->assertSame(2, $promotion->refresh()->stock_quantity);

        $this->assertFalse(
            Promotion::visible()->whereKey($promotion->id)->exists()
        );
    }

    public function test_blocked_and_inactive_promotions_stay_disabled(): void
    {
        $client = $this->client();

        $blocked = $this->promotion();
        $inactive = $this->promotion();

        $order = $this->checkout($client, [
            [$blocked, 1],
            [$inactive, 1],
        ]);

        $blocked->update(['status' => PromotionStatus::Blocked]);
        $inactive->update(['status' => PromotionStatus::Inactive]);

        $this->cancel($client, $order)
            ->assertSessionHas('success');

        $this->assertSame(5, $blocked->refresh()->stock_quantity);
        $this->assertSame(5, $inactive->refresh()->stock_quantity);

        $this->assertSame(PromotionStatus::Blocked, $blocked->status);
        $this->assertSame(PromotionStatus::Inactive, $inactive->status);
    }

    public function test_soft_deleted_promotion_stays_deleted(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();

        $order = $this->checkout($client, [[$promotion, 2]]);

        $promotion->delete();

        $this->cancel($client, $order)
            ->assertSessionHas('success');

        $promotion = Promotion::withTrashed()->findOrFail($promotion->id);

        $this->assertTrue($promotion->trashed());
        $this->assertSame(5, $promotion->stock_quantity);
    }

    public function test_cancellation_rolls_back_if_delivery_update_fails(): void
    {
        $client = $this->client();
        $promotion = $this->promotion();

        $order = $this->checkout($client, [[$promotion, 2]]);

        Delivery::updating(function (Delivery $delivery) {
            if ($delivery->status === DeliveryStatus::Cancelled) {
                throw new \RuntimeException('Simulated delivery update failure.');
            }
        });

        $this->withoutExceptionHandling();

        try {
            $this->cancel($client, $order);

            $this->fail('Expected the delivery update to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Simulated delivery update failure.',
                $exception->getMessage()
            );
        }

        // Every change must have been rolled back.
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(DeliveryStatus::Pending, $order->delivery->status);
        $this->assertNull($order->cancelled_at);
        $this->assertSame(3, $promotion->refresh()->stock_quantity);
    }
}
