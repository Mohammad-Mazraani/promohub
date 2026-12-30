<?php

namespace Tests\Feature\Delivery;

use App\Models\Category;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-27: the delivery manager sees their deliveries and updates their status
class DeliveryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->manager = User::factory()->create(['role' => 'delivery']);
    }

    private function delivery(string $number, array $changes = [], array $order = []): Delivery
    {
        $order = Order::create(array_merge([
            'client_id' => User::factory()->create(['role' => 'client'])->id,
            'order_number' => $number,
            'status' => 'pending',
            'subtotal' => 80,
            'delivery_fee' => 5,
            'tax_amount' => 0,
            'total' => 85,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'shipping_name' => 'Lina Haddad',
            'shipping_phone' => '70123456',
            'shipping_city' => 'Tripoli',
            'shipping_address' => 'Mina Street 4',
        ], $order));

        return $order->delivery()->create(array_merge([
            'status' => 'pending',
            'delivery_manager_id' => $this->manager->id,
            'assigned_at' => now(),
        ], $changes));
    }

    private function addItem(Order $order, string $shop): void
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
        $promotion = Promotion::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'title' => 'Deal',
            'slug' => 'deal-'.$vendor->id,
            'description' => 'A test deal',
            'original_price' => 50,
            'discount_percent' => 20,
            'stock_quantity' => 5,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'status' => 'active',
        ]);
        $order->items()->create([
            'promotion_id' => $promotion->id,
            'vendor_id' => $vendor->id,
            'title' => 'Deal',
            'unit_original_price' => 50,
            'discount_percent' => 20,
            'unit_price' => 40,
            'quantity' => 1,
            'line_total' => 40,
        ]);
    }

    public function test_manager_sees_customer_cash_and_pick_up_shops(): void
    {
        $delivery = $this->delivery('ORD-MINE');
        $this->addItem($delivery->order, 'Beirut Electronics');
        $this->addItem($delivery->order, 'Cedar Fashion');

        $this->actingAs($this->manager)
            ->get(route('delivery.dashboard'))
            ->assertOk()
            ->assertSee('ORD-MINE')
            ->assertSee('Lina Haddad')
            ->assertSee('70123456')
            ->assertSee('Mina Street 4, Tripoli')
            ->assertSee('$85.00')
            ->assertSee('Beirut Electronics')
            ->assertSee('Cedar Fashion')
            ->assertSee('Mark as shipped');
    }

    public function test_manager_sees_only_deliveries_assigned_to_them(): void
    {
        $mine = $this->delivery('ORD-MINE');
        $this->delivery('ORD-OTHER', ['delivery_manager_id' => User::factory()->create(['role' => 'delivery'])->id]);
        $this->delivery('ORD-FREE', ['delivery_manager_id' => null]);

        $this->actingAs($this->manager)
            ->get(route('delivery.dashboard'))
            ->assertOk()
            ->assertViewHas('deliveries', fn ($deliveries) => $deliveries->pluck('id')->all() === [$mine->id])
            ->assertDontSee('ORD-OTHER')
            ->assertDontSee('ORD-FREE');
    }

    public function test_tabs_separate_work_to_do_from_history(): void
    {
        $pending = $this->delivery('ORD-PENDING');
        $shipped = $this->delivery('ORD-SHIPPED', ['status' => 'shipped']);
        $delivered = $this->delivery('ORD-DELIVERED', ['status' => 'delivered']);
        $cancelled = $this->delivery('ORD-CANCELLED', ['status' => 'cancelled'], ['status' => 'cancelled']);

        $expected = [
            'todo' => [$pending->id, $shipped->id],
            'delivered' => [$delivered->id],
            'cancelled' => [$cancelled->id],
        ];

        foreach ($expected as $tab => $ids) {
            $this->actingAs($this->manager)
                ->get(route('delivery.dashboard', ['tab' => $tab]))
                ->assertOk()
                ->assertViewHas('deliveries', fn ($deliveries) => $deliveries->pluck('id')->all() === $ids);
        }
    }

    public function test_pending_delivery_can_be_shipped(): void
    {
        $this->freezeSecond();
        $delivery = $this->delivery('ORD-ONE');

        $this->actingAs($this->manager)
            ->patch(route('delivery.deliveries.ship', $delivery))
            ->assertRedirect()
            ->assertSessionHas('success');

        $delivery->refresh();
        $this->assertSame('shipped', $delivery->status->value);
        $this->assertTrue($delivery->shipped_at->equalTo(now()));
        $this->assertSame('pending', $delivery->order->status->value);
        $this->assertSame('unpaid', $delivery->order->payment_status->value);
    }

    public function test_delivered_completes_the_order_and_marks_it_paid(): void
    {
        $this->freezeSecond();
        $delivery = $this->delivery('ORD-ONE', ['status' => 'shipped', 'shipped_at' => now()->subHour()]);

        $this->actingAs($this->manager)
            ->patch(route('delivery.deliveries.deliver', $delivery))
            ->assertRedirect()
            ->assertSessionHas('success');

        $delivery->refresh();
        $this->assertSame('delivered', $delivery->status->value);
        $this->assertTrue($delivery->delivered_at->equalTo(now()));
        $this->assertSame('completed', $delivery->order->status->value);
        $this->assertSame('paid', $delivery->order->payment_status->value);
    }

    public function test_pending_delivery_cannot_skip_to_delivered(): void
    {
        $delivery = $this->delivery('ORD-ONE');

        $this->actingAs($this->manager)
            ->patch(route('delivery.deliveries.deliver', $delivery))
            ->assertSessionHas('error');

        $delivery->refresh();
        $this->assertSame('pending', $delivery->status->value);
        $this->assertSame('unpaid', $delivery->order->payment_status->value);
    }

    public function test_delivered_and_cancelled_are_final(): void
    {
        foreach (['delivered', 'cancelled'] as $status) {
            $delivery = $this->delivery('ORD-'.$status, ['status' => $status]);

            foreach (['ship', 'deliver'] as $action) {
                $this->actingAs($this->manager)
                    ->patch(route('delivery.deliveries.'.$action, $delivery))
                    ->assertSessionHas('error');

                $this->assertSame($status, $delivery->refresh()->status->value);
            }
        }
    }

    public function test_a_cancelled_order_cannot_be_shipped(): void
    {
        $delivery = $this->delivery('ORD-ONE', [], ['status' => 'cancelled']);

        $this->actingAs($this->manager)
            ->patch(route('delivery.deliveries.ship', $delivery))
            ->assertSessionHas('error');

        $this->assertSame('pending', $delivery->refresh()->status->value);
    }

    public function test_manager_cannot_update_another_managers_delivery(): void
    {
        $other = User::factory()->create(['role' => 'delivery']);
        $pending = $this->delivery('ORD-ONE', ['delivery_manager_id' => $other->id]);
        $shipped = $this->delivery('ORD-TWO', ['delivery_manager_id' => $other->id, 'status' => 'shipped']);

        $this->actingAs($this->manager)->patch(route('delivery.deliveries.ship', $pending))->assertForbidden();
        $this->actingAs($this->manager)->patch(route('delivery.deliveries.deliver', $shipped))->assertForbidden();

        $this->assertSame('pending', $pending->refresh()->status->value);
        $this->assertSame('shipped', $shipped->refresh()->status->value);
    }

    public function test_only_delivery_managers_can_use_the_page(): void
    {
        $delivery = $this->delivery('ORD-ONE');

        $this->get(route('delivery.dashboard'))->assertRedirect(route('login'));

        foreach (['admin', 'client', 'vendor'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('delivery.dashboard'))->assertForbidden();
            $this->actingAs($user)->patch(route('delivery.deliveries.ship', $delivery))->assertForbidden();
        }

        $this->assertSame('pending', $delivery->refresh()->status->value);
    }
}
