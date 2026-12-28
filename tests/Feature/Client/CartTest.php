<?php

namespace Tests\Feature\Client;

use App\Models\Category;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// US-20: Multi-vendor shopping cart
class CartTest extends TestCase
{
    use RefreshDatabase;

    private function client(): User
    {
        return User::factory()->create([
            'role' => 'client',
        ]);
    }

    private function vendor(string $status = 'approved'): Vendor
    {
        $user = User::factory()->create([
            'role' => 'vendor',
        ]);

        return Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Test Shop '.$user->id,
            'slug' => 'test-shop-'.$user->id,
            'status' => $status,
        ]);
    }

    private function promotion(
        Vendor $vendor,
        array $overrides = []
    ): Promotion {
        $category = Category::firstOrCreate(
            ['slug' => 'electronics'],
            [
                'name_en' => 'Electronics',
                'name_ar' => 'إلكترونيات',
                'name_fr' => 'Electronique',
                'is_active' => true,
            ]
        );

        return $vendor->promotions()->create(array_merge([
            'category_id' => $category->id,
            'title' => 'Test Promotion',
            'slug' => 'test-promotion-'.Str::random(8),
            'description' => 'Test promotion description.',
            'original_price' => 80,
            'discount_percent' => 25,
            'stock_quantity' => 15,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(7),
            'status' => 'active',
        ], $overrides));
    }

    public function test_guest_cannot_access_cart(): void
    {
        $this->get(route('cart.index'))
            ->assertRedirect(route('login'));

        $this->post(route('cart.store'))
            ->assertRedirect(route('login'));
    }

    public function test_vendor_cannot_use_customer_cart(): void
    {
        $vendor = $this->vendor();

        $this->actingAs($vendor->user)
            ->get(route('cart.index'))
            ->assertForbidden();

        $this->post(route('cart.store'))
            ->assertForbidden();
    }

    public function test_customer_can_view_empty_cart(): void
    {
        $this->withoutVite();

        $client = $this->client();

        $this->actingAs($client)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertViewIs('client.cart.index');

        $this->getJson(route('cart.index'))
            ->assertOk()
            ->assertJsonCount(0, 'groups')
            ->assertJsonPath('item_count', 0)
            ->assertJsonPath('total', 0)
            ->assertJsonPath('can_checkout', false);
    }

    public function test_customer_can_add_promotion_to_cart(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $this->actingAs($client)
            ->from(route('cart.index'))
            ->post(route('cart.store'), [
                'promotion_id' => $promotion->id,
                'quantity' => 2,
            ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $client->id,
            'promotion_id' => $promotion->id,
            'quantity' => 2,
        ]);

        $this->assertEquals(
            15,
            $promotion->fresh()->stock_quantity
        );
    }

    public function test_adding_same_promotion_increases_quantity(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $this->actingAs($client);

        $this->post(route('cart.store'), [
            'promotion_id' => $promotion->id,
            'quantity' => 2,
        ])->assertSessionHasNoErrors();

        $this->post(route('cart.store'), [
            'promotion_id' => $promotion->id,
            'quantity' => 3,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('cart_items', 1);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $client->id,
            'promotion_id' => $promotion->id,
            'quantity' => 5,
        ]);
    }

    public function test_cart_groups_vendors_and_calculates_totals(): void
    {
        Setting::setValue('delivery_fee', '5.00');

        $client = $this->client();

        $vendor1 = $this->vendor();
        $vendor2 = $this->vendor();

        $promotion1 = $this->promotion($vendor1);
        $promotion2 = $this->promotion($vendor2);

        $client->cartItems()->create([
            'promotion_id' => $promotion1->id,
            'quantity' => 2,
        ]);

        $client->cartItems()->create([
            'promotion_id' => $promotion2->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($client)
            ->getJson(route('cart.index'))
            ->assertOk()
            ->assertJsonCount(2, 'groups')
            ->assertJsonPath('item_count', 3)
            ->assertJsonPath('can_checkout', true);

        $groups = collect($response->json('groups'))
            ->keyBy('vendor_id');

        $this->assertEquals(120, $groups[$vendor1->id]['subtotal']);
        $this->assertEquals(60, $groups[$vendor2->id]['subtotal']);

        $this->assertEquals(180, $response->json('subtotal'));
        $this->assertEquals(60, $response->json('savings'));
        $this->assertEquals(5, $response->json('delivery_fee'));
        $this->assertEquals(185, $response->json('total'));
    }

    public function test_customer_cannot_add_more_than_available_stock(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $this->actingAs($client)
            ->postJson(route('cart.store'), [
                'promotion_id' => $promotion->id,
                'quantity' => 16,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_repeated_addition_cannot_exceed_stock(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $client->cartItems()->create([
            'promotion_id' => $promotion->id,
            'quantity' => 12,
        ]);

        $this->actingAs($client)
            ->postJson(route('cart.store'), [
                'promotion_id' => $promotion->id,
                'quantity' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseHas('cart_items', [
            'promotion_id' => $promotion->id,
            'quantity' => 12,
        ]);
    }

    public function test_unavailable_promotions_cannot_be_added(): void
    {
        $client = $this->client();
        $vendor = $this->vendor();

        $promotions = [
            $this->promotion($vendor, [
                'status' => 'draft',
            ]),
            $this->promotion($vendor, [
                'status' => 'blocked',
            ]),
            $this->promotion($vendor, [
                'stock_quantity' => 0,
            ]),
            $this->promotion($vendor, [
                'start_date' => now()->subDays(10),
                'end_date' => now()->subDay(),
            ]),
            $this->promotion($vendor, [
                'start_date' => now()->addDay(),
            ]),
            $this->promotion($this->vendor('pending')),
        ];

        $this->actingAs($client);

        foreach ($promotions as $promotion) {
            $this->postJson(route('cart.store'), [
                'promotion_id' => $promotion->id,
                'quantity' => 1,
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('promotion_id');
        }

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_customer_can_update_cart_quantity(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $item = $client->cartItems()->create([
            'promotion_id' => $promotion->id,
            'quantity' => 2,
        ]);

        $this->actingAs($client)
            ->patchJson(route('cart.update', $item), [
                'quantity' => 4,
            ])
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 4,
        ]);

        $this->getJson(route('cart.index'))
            ->assertOk()
            ->assertJsonPath('groups.0.items.0.quantity', 4);
    }

    public function test_customer_cannot_update_quantity_beyond_stock(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $item = $client->cartItems()->create([
            'promotion_id' => $promotion->id,
            'quantity' => 2,
        ]);

        $this->actingAs($client)
            ->patchJson(route('cart.update', $item), [
                'quantity' => 16,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $this->actingAs($client)
            ->postJson(route('cart.store'), [
                'promotion_id' => $promotion->id,
                'quantity' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_customer_can_remove_cart_item(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $item = $client->cartItems()->create([
            'promotion_id' => $promotion->id,
            'quantity' => 2,
        ]);

        $this->actingAs($client)
            ->deleteJson(route('cart.destroy', $item))
            ->assertOk();

        $this->assertDatabaseMissing('cart_items', [
            'id' => $item->id,
        ]);

        $this->assertDatabaseHas('promotions', [
            'id' => $promotion->id,
        ]);
    }

    public function test_customer_cannot_access_another_customers_items(): void
    {
        $client = $this->client();
        $otherClient = $this->client();

        $promotion = $this->promotion($this->vendor());

        $item = $otherClient->cartItems()->create([
            'promotion_id' => $promotion->id,
            'quantity' => 2,
        ]);

        $this->actingAs($client)
            ->getJson(route('cart.index'))
            ->assertOk()
            ->assertJsonCount(0, 'groups');

        $this->patchJson(route('cart.update', $item), [
            'quantity' => 3,
        ])->assertForbidden();

        $this->deleteJson(route('cart.destroy', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_soft_deleted_promotion_remains_removable(): void
    {
        $client = $this->client();
        $promotion = $this->promotion($this->vendor());

        $item = $client->cartItems()->create([
            'promotion_id' => $promotion->id,
            'quantity' => 2,
        ]);

        $promotion->delete();

        $this->actingAs($client)
            ->getJson(route('cart.index'))
            ->assertOk()
            ->assertJsonPath('can_checkout', false)
            ->assertJsonPath('groups.0.items.0.is_available', false);

        $this->deleteJson(route('cart.destroy', $item))
            ->assertOk();

        $this->assertDatabaseMissing('cart_items', [
            'id' => $item->id,
        ]);
    }
}
