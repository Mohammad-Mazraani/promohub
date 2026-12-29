<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// US-17: promotion details page
class PromotionDetailsTest extends TestCase
{
    use RefreshDatabase;

    private Vendor $vendor;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->vendor = Vendor::create([
            'user_id' => User::factory()->create(['role' => 'vendor'])->id,
            'shop_name' => 'Beirut Electronics',
            'slug' => 'beirut-electronics',
            'status' => 'approved',
        ]);

        $this->category = Category::create([
            'name_en' => 'Electronics',
            'name_ar' => 'إلكترونيات',
            'name_fr' => 'Électronique',
            'slug' => 'electronics',
            'is_active' => true,
        ]);
    }

    private function promotion(array $overrides = []): Promotion
    {
        return Promotion::create(array_merge([
            'vendor_id' => $this->vendor->id,
            'category_id' => $this->category->id,
            'title' => 'Wireless Headphones',
            'slug' => 'wireless-headphones-'.Str::lower(Str::random(5)),
            'description' => 'Noise cancelling, 30 hours of battery.',
            'original_price' => 120,
            'discount_percent' => 25,
            'stock_quantity' => 7,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(3),
            'status' => 'active',
        ], $overrides));
    }

    public function test_guest_sees_price_savings_stock_shop_and_description(): void
    {
        $promotion = $this->promotion();

        $this->get(route('promotions.show', $promotion))
            ->assertOk()
            ->assertSee('Wireless Headphones')
            ->assertSee('$90.00')
            ->assertSee('$120.00')
            ->assertSee('-25%')
            ->assertSee('You save $30.00')
            ->assertSee('7 left in stock')
            ->assertSee('Noise cancelling, 30 hours of battery.')
            ->assertSee(route('stores.show', $this->vendor), false)
            ->assertSee('Log in to add to cart');
    }

    public function test_the_url_uses_the_promotion_slug(): void
    {
        $promotion = $this->promotion(['slug' => 'wireless-headphones']);

        $this->assertStringEndsWith('/promotions/wireless-headphones', route('promotions.show', $promotion));
    }

    public function test_client_sees_add_to_cart_limited_to_stock(): void
    {
        $promotion = $this->promotion();
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->get(route('promotions.show', $promotion))
            ->assertOk()
            ->assertSee(route('cart.store'), false)
            ->assertSee('max="7"', false)
            ->assertSee('Add to cart');
    }

    public function test_add_to_cart_from_the_details_page_works(): void
    {
        $promotion = $this->promotion();
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->from(route('promotions.show', $promotion))
            ->post(route('cart.store'), ['promotion_id' => $promotion->id, 'quantity' => 2])
            ->assertRedirect(route('promotions.show', $promotion))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cart_items', ['user_id' => $client->id, 'promotion_id' => $promotion->id, 'quantity' => 2]);
    }

    public function test_vendors_do_not_see_the_add_to_cart_form(): void
    {
        $promotion = $this->promotion();

        $this->actingAs($this->vendor->user)
            ->get(route('promotions.show', $promotion))
            ->assertOk()
            ->assertDontSee('Add to cart');
    }

    public function test_promotions_that_cannot_be_bought_return_404(): void
    {
        $cases = [
            ['status' => 'draft'],
            ['status' => 'blocked'],
            ['end_date' => now()->subMinute()],
            ['start_date' => now()->addDay()],
            ['stock_quantity' => 0],
        ];

        foreach ($cases as $overrides) {
            $promotion = $this->promotion($overrides);

            $this->get(route('promotions.show', $promotion))->assertNotFound();
        }
    }

    public function test_promotion_of_a_suspended_shop_returns_404(): void
    {
        $promotion = $this->promotion();
        $this->vendor->update(['status' => 'suspended']);

        $this->get(route('promotions.show', $promotion))->assertNotFound();
    }

    public function test_promotion_cards_link_to_the_details_page(): void
    {
        $promotion = $this->promotion();

        $this->get(route('catalogue.index'))
            ->assertOk()
            ->assertSee(route('promotions.show', $promotion), false);
    }

    public function test_client_can_add_one_from_a_promotion_card(): void
    {
        $promotion = $this->promotion();
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->get(route('catalogue.index'))
            ->assertSee(route('cart.store'), false);
    }
}
