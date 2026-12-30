<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-26: the admin sees all orders and assigns each delivery
class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function manager(array $changes = []): User
    {
        return User::factory()->create(array_merge(['role' => 'delivery'], $changes));
    }

    private function order(string $number, array $delivery = [], ?User $client = null): Order
    {
        $order = Order::create([
            'client_id' => ($client ?? User::factory()->create(['role' => 'client']))->id,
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

        $order->invoice()->create([
            'invoice_number' => 'INV-'.$number,
            'issued_at' => now(),
            'subtotal' => 80,
            'delivery_fee' => 5,
            'tax_amount' => 0,
            'total' => 85,
        ]);

        $order->delivery()->create(array_merge(['status' => 'pending'], $delivery));

        return $order;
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

    public function test_admin_sees_order_client_vendors_total_status_and_invoice(): void
    {
        $client = User::factory()->create(['role' => 'client', 'name' => 'Lina Haddad']);
        $order = $this->order('ORD-ONE', [], $client);
        $this->addItem($order, 'Beirut Electronics');
        $this->addItem($order, 'Cedar Fashion');

        $this->actingAs($this->admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('ORD-ONE')
            ->assertSee('Lina Haddad')
            ->assertSee('Beirut Electronics, Cedar Fashion')
            ->assertSee('$85.00')
            ->assertSee('INV-ORD-ONE')
            ->assertSee('Pending');
    }

    public function test_unassigned_filter_shows_only_pending_orders_without_a_manager(): void
    {
        $free = $this->order('ORD-FREE');
        $this->order('ORD-TAKEN', ['delivery_manager_id' => $this->manager()->id]);
        $this->order('ORD-CANCELLED', ['status' => 'cancelled']);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.index', ['tab' => 'unassigned']))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$free->id])
            ->assertViewHas('counts', fn ($counts) => $counts['all'] === 3
                && $counts['unassigned'] === 1
                && $counts['pending'] === 2
                && $counts['cancelled'] === 1);
    }

    public function test_search_finds_orders_by_number_or_client(): void
    {
        $client = User::factory()->create(['role' => 'client', 'name' => 'Lina Haddad']);
        $first = $this->order('ORD-AAA', [], $client);
        $second = $this->order('ORD-BBB', [], User::factory()->create(['role' => 'client', 'name' => 'Omar Saad']));

        foreach (['AAA' => $first, 'Omar' => $second] as $search => $expected) {
            $this->actingAs($this->admin)
                ->get(route('admin.orders.index', ['q' => $search]))
                ->assertOk()
                ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$expected->id]);
        }
    }

    public function test_assign_list_shows_only_active_delivery_managers(): void
    {
        $active = $this->manager();
        $this->manager(['status' => 'suspended']);
        $this->order('ORD-ONE');

        $this->actingAs($this->admin)
            ->get(route('admin.orders.index'))
            ->assertViewHas('deliveryManagers', fn ($managers) => $managers->pluck('id')->all() === [$active->id]);
    }

    public function test_assigning_saves_the_manager_who_assigned_and_when(): void
    {
        $this->freezeSecond();
        $manager = $this->manager();
        $order = $this->order('ORD-ONE');

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.assign', $order), ['delivery_manager_id' => $manager->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $delivery = $order->delivery()->first();
        $this->assertSame($manager->id, $delivery->delivery_manager_id);
        $this->assertSame($this->admin->id, $delivery->assigned_by);
        $this->assertTrue($delivery->assigned_at->equalTo(now()));
        $this->assertSame('pending', $delivery->status->value);
    }

    public function test_a_pending_delivery_can_move_to_another_manager(): void
    {
        $order = $this->order('ORD-ONE', ['delivery_manager_id' => $this->manager()->id]);
        $second = $this->manager();

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.assign', $order), ['delivery_manager_id' => $second->id])
            ->assertSessionHas('success');

        $this->assertSame($second->id, $order->delivery()->first()->delivery_manager_id);
    }

    public function test_only_active_delivery_managers_can_be_assigned(): void
    {
        $order = $this->order('ORD-ONE');
        $wrong = [
            User::factory()->create(['role' => 'client'])->id,
            User::factory()->create(['role' => 'vendor'])->id,
            $this->manager(['status' => 'suspended'])->id,
            999999,
            '',
        ];

        foreach ($wrong as $id) {
            $this->actingAs($this->admin)
                ->patch(route('admin.orders.assign', $order), ['delivery_manager_id' => $id])
                ->assertSessionHasErrors('delivery_manager_id');
        }

        $this->assertNull($order->delivery()->first()->delivery_manager_id);
    }

    public function test_shipped_delivered_or_cancelled_deliveries_cannot_be_reassigned(): void
    {
        $first = $this->manager();
        $second = $this->manager();

        foreach (['shipped', 'delivered', 'cancelled'] as $status) {
            $order = $this->order('ORD-'.$status, ['status' => $status, 'delivery_manager_id' => $first->id]);

            $this->actingAs($this->admin)
                ->patch(route('admin.orders.assign', $order), ['delivery_manager_id' => $second->id])
                ->assertSessionHas('error');

            $this->assertSame($first->id, $order->delivery()->first()->delivery_manager_id);
        }
    }

    public function test_only_admins_can_see_or_assign_orders(): void
    {
        $order = $this->order('ORD-ONE');
        $manager = $this->manager();

        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));

        foreach (['client', 'vendor', 'delivery'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('admin.orders.index'))->assertForbidden();
            $this->actingAs($user)
                ->patch(route('admin.orders.assign', $order), ['delivery_manager_id' => $manager->id])
                ->assertForbidden();
        }

        $this->assertNull($order->delivery()->first()->delivery_manager_id);
    }
}
