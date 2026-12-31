<?php

namespace Tests\Feature\Vendor;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('vendor.orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_a_client_cannot_open_the_vendor_orders_page(): void
    {
        /** @var User $client */
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)
            ->get(route('vendor.orders.index'))
            ->assertForbidden();
    }

    private function vendor(string $shop): Vendor
    {
        $user = User::factory()->create(['role' => UserRole::Vendor]);

        return Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $shop,
            'slug' => 'shop-'.$user->id,
            'status' => 'approved',
        ]);
    }

    // $lines: [[Vendor, item title, quantity, unit price], ...]
    private function order(string $number, array $lines, array $delivery = [], string $status = 'pending'): Order
    {
        $order = Order::create([
            'client_id' => User::factory()->create(['role' => UserRole::Client])->id,
            'order_number' => $number,
            'status' => $status,
            'subtotal' => 999,
            'delivery_fee' => 5,
            'tax_amount' => 0,
            'total' => 1004,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'shipping_name' => 'Test Client',
            'shipping_phone' => '70123456',
            'shipping_city' => 'Beirut',
            'shipping_address' => 'Main Street 1',
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'food'],
            ['name_en' => 'Food', 'name_ar' => 'Food', 'name_fr' => 'Food'],
        );

        foreach ($lines as $index => [$vendor, $title, $quantity, $price]) {
            $promotion = Promotion::create([
                'vendor_id' => $vendor->id,
                'category_id' => $category->id,
                'title' => $title,
                'slug' => strtolower($number).'-'.$index,
                'description' => 'A test deal',
                'original_price' => $price * 2,
                'discount_percent' => 50,
                'stock_quantity' => 5,
                'start_date' => now()->subDay(),
                'end_date' => now()->addDay(),
                'status' => 'active',
            ]);

            $order->items()->create([
                'promotion_id' => $promotion->id,
                'vendor_id' => $vendor->id,
                'title' => $title,
                'unit_original_price' => $price * 2,
                'discount_percent' => 50,
                'unit_price' => $price,
                'quantity' => $quantity,
                'line_total' => $price * $quantity,
            ]);
        }

        $order->delivery()->create(array_merge(['status' => 'pending'], $delivery));

        return $order;
    }

    public function test_each_vendor_sees_only_their_part_of_a_shared_order(): void
    {
        $this->withoutVite();
        $first = $this->vendor('Beirut Electronics');
        $second = $this->vendor('Cedar Fashion');
        $this->order('ORD-SHARED', [[$first, 'Phone Case', 2, 15], [$second, 'Winter Scarf', 1, 40]]);
        $this->order('ORD-SECOND', [[$second, 'Blue Hat', 1, 10]]);

        $this->actingAs($first->user)
            ->get(route('vendor.orders.index'))
            ->assertOk()
            ->assertSee('ORD-SHARED')
            ->assertSee('Phone Case')
            ->assertSee('$30.00')
            ->assertDontSee('Winter Scarf')
            ->assertDontSee('$40.00')
            ->assertDontSee('$1,004.00')
            ->assertDontSee('ORD-SECOND');

        $this->actingAs($second->user)
            ->get(route('vendor.orders.index'))
            ->assertOk()
            ->assertSee('ORD-SHARED')
            ->assertSee('ORD-SECOND')
            ->assertSee('Winter Scarf')
            ->assertDontSee('Phone Case');
    }

    public function test_orders_can_be_filtered_by_delivery_status(): void
    {
        $this->withoutVite();
        $vendor = $this->vendor('Beirut Electronics');
        $this->order('ORD-PENDING', [[$vendor, 'Phone Case', 1, 15]]);
        $shipped = $this->order('ORD-SHIPPED', [[$vendor, 'Phone Case', 1, 15]], ['status' => 'shipped']);

        $this->actingAs($vendor->user)
            ->get(route('vendor.orders.index', ['status' => 'shipped']))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$shipped->id]);
    }

    public function test_revenue_counts_only_own_items_delivered_this_month(): void
    {
        $this->withoutVite();
        $this->travelTo(now()->startOfMonth()->addDays(14));
        $vendor = $this->vendor('Beirut Electronics');
        $other = $this->vendor('Cedar Fashion');
        $line = [$vendor, 'Phone Case', 1, 100];

        $this->order('ORD-DELIVERED', [[$vendor, 'Phone Case', 2, 15], [$other, 'Winter Scarf', 1, 40]],
            ['status' => 'delivered', 'delivered_at' => now()], 'completed');
        $this->order('ORD-LAST-MONTH', [$line],
            ['status' => 'delivered', 'delivered_at' => now()->subMonth()], 'completed');
        $this->order('ORD-PENDING', [$line]);
        $this->order('ORD-SHIPPED', [$line], ['status' => 'shipped', 'shipped_at' => now()]);
        $this->order('ORD-CANCELLED', [$line], ['status' => 'cancelled', 'cancelled_at' => now()], 'cancelled');

        $this->actingAs($vendor->user)
            ->get(route('vendor.orders.index'))
            ->assertOk()
            ->assertViewHas('revenue', fn ($revenue) => (float) $revenue === 30.0);
    }

    public function test_items_sold_on_the_dashboard_ignores_cancelled_orders(): void
    {
        $this->withoutVite();
        $vendor = $this->vendor('Beirut Electronics');
        $this->order('ORD-ONE', [[$vendor, 'Phone Case', 4321, 1]]);
        $this->order('ORD-TWO', [[$vendor, 'Phone Case', 1234, 1]], ['status' => 'cancelled'], 'cancelled');

        $this->actingAs($vendor->user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('4321')
            ->assertDontSee('5555');
    }
}
