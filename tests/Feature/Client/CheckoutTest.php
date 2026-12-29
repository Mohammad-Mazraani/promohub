<?php

namespace Tests\Feature\Client;

use App\Models\Category;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-21 Checkout with cash on delivery
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private array $form = [
        'shipping_name' => 'Test Client',
        'shipping_phone' => '70123456',
        'shipping_city' => 'Beirut',
        'shipping_address' => 'Main Street 1',
    ];

    private function client(): User
    {
        /** @var User $user */
        $user = User::factory()->create(['role' => 'client']);

        return $user;
    }

    private function promotion(array $changes = []): Promotion
    {
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $vendor = Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => 'Test Shop',
            'slug' => 'shop-'.$vendorUser->id,
            'status' => 'approved',
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'food'],
            ['name_en' => 'Food', 'name_ar' => 'Food', 'name_fr' => 'Food'],
        );

        return Promotion::create(array_merge([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'title' => 'Test Deal',
            'slug' => 'deal-'.$vendor->id,
            'description' => 'A test deal',
            'original_price' => 100,
            'discount_percent' => 20,
            'stock_quantity' => 5,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'status' => 'active',
        ], $changes));
    }

    public function test_checkout_creates_one_order_invoice_and_delivery(): void
    {
        Setting::setValue('delivery_fee', '3.00');
        $client = $this->client();
        $first = $this->promotion();
        $second = $this->promotion();
        $client->cartItems()->create(['promotion_id' => $first->id, 'quantity' => 2]);
        $client->cartItems()->create(['promotion_id' => $second->id, 'quantity' => 1]);

        // The fake total must be ignored
        $this->actingAs($client)
            ->post(route('checkout.store'), $this->form + ['total' => 1])
            ->assertSessionHas('success');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('deliveries', 1);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('orders', ['subtotal' => 240, 'total' => 243]);
        $this->assertDatabaseHas('deliveries', ['status' => 'pending']);
        $this->assertSame(3, $first->refresh()->stock_quantity);
        $this->assertSame(4, $second->refresh()->stock_quantity);
    }

    public function test_delivery_details_are_required(): void
    {
        $this->actingAs($this->client())
            ->post(route('checkout.store'), [])
            ->assertSessionHasErrors(['shipping_name', 'shipping_phone', 'shipping_city', 'shipping_address']);
    }

    public function test_an_expired_item_stops_checkout(): void
    {
        $this->assertCheckoutStops(['end_date' => now()->subHour()], 1);
    }

    public function test_not_enough_stock_stops_checkout(): void
    {
        $this->assertCheckoutStops(['stock_quantity' => 1], 2);
    }

    private function assertCheckoutStops(array $changes, int $quantity): void
    {
        $client = $this->client();
        $good = $this->promotion();
        $bad = $this->promotion($changes);
        $client->cartItems()->create(['promotion_id' => $good->id, 'quantity' => 1]);
        $client->cartItems()->create(['promotion_id' => $bad->id, 'quantity' => $quantity]);

        $this->actingAs($client)
            ->post(route('checkout.store'), $this->form)
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 2);
        $this->assertSame(5, $good->refresh()->stock_quantity);
    }
}
