<?php

namespace Tests\Feature\Client;

use App\Models\Category;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-22: Customer order history and delivery tracking
class OrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function client(): User
    {
        return User::factory()->create(['role' => 'client']);
    }

    private function order(
        User $client,
        string $number,
        string $placedAt = '2026-12-25 10:00:00'
    ): Order {
        $order = Order::create([
            'client_id' => $client->id,
            'order_number' => $number,
            'status' => 'pending',
            'subtotal' => 80,
            'delivery_fee' => 5,
            'tax_amount' => 0,
            'total' => 85,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'shipping_name' => 'Test Client',
            'shipping_phone' => '70123456',
            'shipping_city' => 'Beirut',
            'shipping_address' => 'Main Street 1',
        ]);

        $order->forceFill(['created_at' => $placedAt])->save();

        $order->delivery()->create(['status' => 'pending']);

        return $order;
    }

    private function promotion(string $shop, string $title): Promotion
    {
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $vendor = Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => $shop,
            'slug' => 'shop-'.$vendorUser->id,
            'status' => 'approved',
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'food'],
            ['name_en' => 'Food', 'name_ar' => 'Food', 'name_fr' => 'Food'],
        );

        return Promotion::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'title' => $title,
            'slug' => 'deal-'.$vendor->id,
            'description' => 'A test deal',
            'original_price' => 100,
            'discount_percent' => 20,
            'stock_quantity' => 5,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'status' => 'active',
        ]);
    }

    public function test_guests_cannot_access_order_history(): void
    {
        $this->get(route('client.orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_other_roles_cannot_access_order_history(): void
    {
        foreach (['admin', 'vendor', 'delivery'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('client.orders.index'))
                ->assertForbidden();
        }
    }

    public function test_customer_can_view_empty_order_history(): void
    {
        $this->actingAs($this->client())
            ->get(route('client.orders.index'))
            ->assertOk()
            ->assertSee('No orders yet')
            ->assertSee('Browse deals');
    }

    public function test_customer_sees_only_own_orders_newest_first(): void
    {
        $client = $this->client();

        $older = $this->order(
            $client,
            'ORD-OLDER',
            '2026-12-25 10:00:00'
        );

        $newer = $this->order(
            $client,
            'ORD-NEWER',
            '2026-12-26 10:00:00'
        );

        $this->order($this->client(), 'ORD-PRIVATE');

        $this->actingAs($client)
            ->get(route('client.orders.index'))
            ->assertOk()
            ->assertSee('ORD-NEWER')
            ->assertSee('ORD-OLDER')
            ->assertDontSee('ORD-PRIVATE')
            ->assertViewHas('orders', fn ($orders) =>
                $orders->pluck('id')->all() === [$newer->id, $older->id]
            )
            ->assertViewHas('selectedOrder', fn ($order) =>
                $order->is($newer)
            );
    }

    public function test_customer_can_select_an_older_order(): void
    {
        $client = $this->client();

        $older = $this->order(
            $client,
            'ORD-OLDER',
            '2026-12-25 10:00:00'
        );

        $this->order(
            $client,
            'ORD-NEWER',
            '2026-12-26 10:00:00'
        );

        $this->actingAs($client)
            ->get(route('client.orders.index', ['order' => $older->id]))
            ->assertOk()
            ->assertViewHas('selectedOrder', fn ($order) =>
                $order->is($older)
            );
    }

    public function test_customer_cannot_access_another_customers_order(): void
    {
        $client = $this->client();
        $otherOrder = $this->order($this->client(), 'ORD-PRIVATE');

        $this->actingAs($client)
            ->get(route('client.orders.index', ['order' => $otherOrder->id]))
            ->assertNotFound();
    }

    public function test_nonexistent_order_returns_not_found(): void
    {
        $this->actingAs($this->client())
            ->get(route('client.orders.index', ['order' => 999999]))
            ->assertNotFound();
    }

    public function test_pending_order_displays_tracking_timeline(): void
    {
        $client = $this->client();
        $this->order($client, 'ORD-PENDING');

        $this->actingAs($client)
            ->get(route('client.orders.index'))
            ->assertOk()
            ->assertSee('Order placed')
            ->assertSee('25 Dec 2026, 10:00')
            ->assertSee('Pending')
            ->assertSee('Shipped')
            ->assertSee('Delivered')
            ->assertSee('Not reached yet');
    }

    public function test_shipped_order_displays_shipping_timestamp(): void
    {
        $client = $this->client();
        $order = $this->order($client, 'ORD-SHIPPED');

        $order->delivery->update([
            'status' => 'shipped',
            'shipped_at' => '2026-12-26 12:30:00',
        ]);

        $this->actingAs($client)
            ->get(route('client.orders.index'))
            ->assertOk()
            ->assertSee('Shipped')
            ->assertSee('26 Dec 2026, 12:30')
            ->assertSee('Not reached yet');
    }

    public function test_delivered_order_displays_all_timestamps(): void
    {
        $client = $this->client();
        $order = $this->order($client, 'ORD-DELIVERED');

        $order->update(['status' => 'completed']);

        $order->delivery->update([
            'status' => 'delivered',
            'shipped_at' => '2026-12-26 12:30:00',
            'delivered_at' => '2026-12-27 15:45:00',
        ]);

        $this->actingAs($client)
            ->get(route('client.orders.index'))
            ->assertOk()
            ->assertSee('25 Dec 2026, 10:00')
            ->assertSee('26 Dec 2026, 12:30')
            ->assertSee('27 Dec 2026, 15:45')
            ->assertDontSee('Not reached yet');
    }

    public function test_checkout_redirects_to_order_with_items_grouped_by_vendor(): void
    {
        $client = $this->client();

        $first = $this->promotion('Beirut Electronics', 'Bluetooth Speaker');
        $second = $this->promotion('Cedar Fashion', 'Cotton Shirt');

        $client->cartItems()->create([
            'promotion_id' => $first->id,
            'quantity' => 1,
        ]);

        $client->cartItems()->create([
            'promotion_id' => $second->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($client)
            ->post(route('checkout.store'), [
                'shipping_name' => 'Test Client',
                'shipping_phone' => '70123456',
                'shipping_city' => 'Beirut',
                'shipping_address' => 'Main Street 1',
            ]);

        $response->assertSessionHas('success');

        $order = Order::where('client_id', $client->id)->firstOrFail();

        $response->assertRedirect(
            route('client.orders.index', ['order' => $order->id])
        );

        $this->get(route('client.orders.index', ['order' => $order->id]))
            ->assertOk()
            ->assertSee('Beirut Electronics')
            ->assertSee('Bluetooth Speaker')
            ->assertSee('Cedar Fashion')
            ->assertSee('Cotton Shirt')
            ->assertViewHas('itemsByVendor', fn ($groups) =>
                $groups->count() === 2
                && $groups->has($first->vendor_id)
                && $groups->has($second->vendor_id)
            );
    }

    public function test_customer_can_reach_the_orders_from_the_dashboard(): void
    {
        $this->actingAs($this->client())
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee(route('client.orders.index'), false)
            ->assertSee(route('catalogue.index'), false);
    }

    public function test_footer_contains_order_history_link(): void
    {
        $this->actingAs($this->client())
            ->get(route('client.orders.index'))
            ->assertOk()
            ->assertSee('href="'.route('client.orders.index').'"', false);
    }
}
