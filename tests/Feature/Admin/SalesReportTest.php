<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-29: the sales report on the admin dashboard
class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(now()->startOfMonth()->addDays(14));
    }

    private function delivered(): array
    {
        return ['status' => 'delivered', 'delivered_at' => now()];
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

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    public function test_report_adds_up_the_delivered_sales_of_all_shops(): void
    {
        $first = $this->vendor('Beirut Electronics');
        $second = $this->vendor('Cedar Fashion');
        $line = [$first, 'Old Radio', 1, 500];

        $this->order('ORD-ONE', [[$first, 'Phone Case', 2, 15], [$second, 'Winter Scarf', 1, 40]], $this->delivered(), 'completed');
        $this->order('ORD-TWO', [[$second, 'Blue Hat', 3, 10]], $this->delivered(), 'completed');
        $this->order('ORD-LAST-MONTH', [$line], ['status' => 'delivered', 'delivered_at' => now()->subMonth()], 'completed');
        $this->order('ORD-PENDING', [$line]);
        $this->order('ORD-SHIPPED', [$line], ['status' => 'shipped', 'shipped_at' => now()]);
        $this->order('ORD-CANCELLED', [$line], ['status' => 'cancelled', 'cancelled_at' => now()], 'cancelled');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('$100.00')
            ->assertSee('Beirut Electronics')
            ->assertSee('Cedar Fashion')
            ->assertDontSee('Old Radio');

        $report = $response->viewData('report');

        $this->assertEquals(100, $report['revenue']);
        $this->assertSame(2, $report['orders']);
        $this->assertSame(6, $report['items']);

        // Best shop first: Cedar Fashion 40 + 30, then Beirut Electronics 30
        $this->assertSame([$second->id, $first->id], $report['bestVendors']->pluck('vendor_id')->all());
        $this->assertEquals([70, 30], $report['bestVendors']->pluck('revenue')->all());
        $this->assertEquals([2, 1], $report['bestVendors']->pluck('orders_count')->all());

        $this->assertSame('Winter Scarf', $report['topPromotions']->first()->title);
        $this->assertCount(3, $report['topPromotions']);
    }

    public function test_vendor_and_admin_see_the_same_revenue_for_a_shop(): void
    {
        $vendor = $this->vendor('Beirut Electronics');
        $this->order('ORD-ONE', [[$vendor, 'Phone Case', 3, 19.99]], $this->delivered(), 'completed');

        $admin = $this->actingAs($this->admin())->get(route('admin.dashboard'))->viewData('report');
        $own = $this->actingAs($vendor->user)->get(route('vendor.dashboard'))->viewData('report');

        $this->assertEquals($own['revenue'], $admin['bestVendors']->first()->revenue);
    }

    public function test_lists_are_limited_to_five(): void
    {
        $lines = [];
        foreach (range(1, 6) as $number) {
            $lines[] = [$this->vendor('Shop '.$number), 'Deal '.$number, 1, $number * 10];
        }
        $this->order('ORD-ONE', $lines, $this->delivered(), 'completed');

        $report = $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->viewData('report');

        $this->assertCount(5, $report['bestVendors']);
        $this->assertCount(5, $report['topPromotions']);
        $this->assertSame('Deal 6', $report['topPromotions']->first()->title);
    }

    public function test_empty_report_shows_a_message(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('No delivered orders this month yet.');
    }

    public function test_only_admins_see_the_report(): void
    {
        foreach ([UserRole::Client, UserRole::Vendor, UserRole::Delivery] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('admin.dashboard'))
                ->assertForbidden();
        }
    }
}
