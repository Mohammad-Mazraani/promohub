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

// US-29: the sales report on the vendor dashboard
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

    public function test_report_counts_only_own_items_delivered_this_month(): void
    {
        $vendor = $this->vendor('Beirut Electronics');
        $other = $this->vendor('Cedar Fashion');
        $line = [$vendor, 'Phone Case', 1, 100];

        $this->order('ORD-ONE', [[$vendor, 'Phone Case', 2, 15], [$vendor, 'Speaker', 1, 60], [$other, 'Winter Scarf', 1, 40]],
            $this->delivered(), 'completed');
        $this->order('ORD-TWO', [[$vendor, 'Charger', 3, 10]], $this->delivered(), 'completed');
        $this->order('ORD-LAST-MONTH', [$line], ['status' => 'delivered', 'delivered_at' => now()->subMonth()], 'completed');
        $this->order('ORD-PENDING', [$line]);
        $this->order('ORD-SHIPPED', [$line], ['status' => 'shipped', 'shipped_at' => now()]);
        $this->order('ORD-CANCELLED', [$line], ['status' => 'cancelled', 'cancelled_at' => now()], 'cancelled');

        $this->actingAs($vendor->user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Sales this month')
            ->assertSee('$120.00')
            ->assertDontSee('Winter Scarf')
            ->assertViewHas('report', fn ($report) => $report['revenue'] === 120.0
                && $report['orders'] === 2
                && $report['items'] === 6
                && $report['topPromotions']->pluck('title')->all() === ['Speaker', 'Phone Case', 'Charger']);
    }

    public function test_revenue_is_the_same_as_on_the_orders_page(): void
    {
        $vendor = $this->vendor('Beirut Electronics');
        $this->order('ORD-ONE', [[$vendor, 'Phone Case', 3, 19.99]], $this->delivered(), 'completed');

        $orders = $this->actingAs($vendor->user)->get(route('vendor.orders.index'))->assertOk();
        $dashboard = $this->actingAs($vendor->user)->get(route('vendor.dashboard'))->assertOk();

        $this->assertEquals(59.97, $dashboard->viewData('report')['revenue']);
        $this->assertEquals($orders->viewData('revenue'), $dashboard->viewData('report')['revenue']);
    }

    public function test_sales_of_the_same_promotion_are_added_together_and_limited_to_five(): void
    {
        $vendor = $this->vendor('Beirut Electronics');
        $first = $this->order('ORD-ONE', [
            [$vendor, 'Deal A', 1, 10], [$vendor, 'Deal B', 1, 20], [$vendor, 'Deal C', 1, 30],
            [$vendor, 'Deal D', 1, 40], [$vendor, 'Deal E', 1, 50], [$vendor, 'Deal F', 1, 60],
        ], $this->delivered(), 'completed');

        // A second order buys Deal A again, 9 times
        $second = $this->order('ORD-TWO', [], $this->delivered(), 'completed');
        $item = $first->items()->where('title', 'Deal A')->firstOrFail()->replicate();
        $item->fill(['order_id' => $second->id, 'quantity' => 9, 'line_total' => 90])->save();

        $top = $this->actingAs($vendor->user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->viewData('report')['topPromotions'];

        $this->assertSame(['Deal A', 'Deal F', 'Deal E', 'Deal D', 'Deal C'], $top->pluck('title')->all());
        $this->assertEquals(10, $top->first()->sold);
        $this->assertEquals(100, $top->first()->revenue);
    }

    public function test_empty_report_shows_a_message(): void
    {
        $this->actingAs($this->vendor('Beirut Electronics')->user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('No delivered orders this month yet.');
    }

    public function test_a_shop_that_is_not_approved_has_no_report(): void
    {
        $vendor = $this->vendor('New Shop');
        $vendor->update(['status' => 'pending']);

        $response = $this->actingAs($vendor->user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('waiting for admin approval')
            ->assertDontSee('Sales this month');

        $this->assertNull($response->viewData('report'));
    }
}
