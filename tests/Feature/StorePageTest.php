<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// US-18: a vendor's public store page
class StorePageTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->category = Category::create([
            'name_en' => 'Electronics',
            'name_ar' => 'إلكترونيات',
            'name_fr' => 'Électronique',
            'slug' => 'electronics',
            'is_active' => true,
        ]);
    }

    private function vendor(string $shop, string $status = 'approved', array $extra = []): Vendor
    {
        return Vendor::create(array_merge([
            'user_id' => User::factory()->create(['role' => 'vendor'])->id,
            'shop_name' => $shop,
            'slug' => Str::slug($shop),
            'description' => "Welcome to $shop.",
            'status' => $status,
            'approved_at' => $status === 'approved' ? now() : null,
        ], $extra));
    }

    private function promotion(Vendor $vendor, string $title, array $overrides = []): Promotion
    {
        return Promotion::create(array_merge([
            'vendor_id' => $vendor->id,
            'category_id' => $this->category->id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'description' => 'Test promotion.',
            'original_price' => 100,
            'discount_percent' => 20,
            'stock_quantity' => 10,
            'start_date' => now()->subDay(),
            'end_date' => now()->addWeek(),
            'status' => 'active',
        ], $overrides));
    }

    public function test_guest_sees_an_approved_shop_with_its_details(): void
    {
        $vendor = $this->vendor('Beirut Electronics', extra: [
            'phone' => '+961 1 234 567',
            'city' => 'Beirut',
            'business_email' => 'shop@beirut.test',
        ]);

        $this->get(route('stores.show', $vendor))
            ->assertOk()
            ->assertSee('Beirut Electronics')
            ->assertSee('Welcome to Beirut Electronics.')
            ->assertSee('+961 1 234 567')
            ->assertSee('Beirut')
            ->assertSee('shop@beirut.test');
    }

    public function test_the_store_url_uses_the_shop_slug(): void
    {
        $vendor = $this->vendor('Cedar Fashion');

        $this->assertStringEndsWith('/stores/cedar-fashion', route('stores.show', $vendor));
    }

    public function test_only_this_shops_visible_promotions_are_listed(): void
    {
        $vendor = $this->vendor('Beirut Electronics');
        $other = $this->vendor('Cedar Fashion');

        $this->promotion($vendor, 'Live Headphones');
        $this->promotion($vendor, 'Draft Speaker', ['status' => 'draft']);
        $this->promotion($vendor, 'Blocked Charger', ['status' => 'blocked']);
        $this->promotion($vendor, 'Ended Camera', ['end_date' => now()->subMinute()]);
        $this->promotion($vendor, 'Sold Out Mouse', ['stock_quantity' => 0]);
        $this->promotion($other, 'Other Shop Jacket');

        $this->get(route('stores.show', $vendor))
            ->assertOk()
            ->assertSee('Live Headphones')
            ->assertDontSee('Draft Speaker')
            ->assertDontSee('Blocked Charger')
            ->assertDontSee('Ended Camera')
            ->assertDontSee('Sold Out Mouse')
            ->assertDontSee('Other Shop Jacket');
    }

    public function test_shops_that_are_not_approved_have_no_public_page(): void
    {
        foreach (['pending', 'rejected', 'suspended'] as $status) {
            $vendor = $this->vendor("Shop $status", $status);

            $this->get(route('stores.show', $vendor))->assertNotFound();
        }
    }

    public function test_unknown_shop_returns_404(): void
    {
        $this->get('/stores/no-such-shop')->assertNotFound();
    }

    public function test_promotions_are_paginated_twelve_per_page(): void
    {
        $vendor = $this->vendor('Beirut Electronics');

        foreach (range(1, 13) as $i) {
            $this->promotion($vendor, "Deal number $i");
        }

        $this->get(route('stores.show', $vendor))
            ->assertOk()
            ->assertViewHas('promotions', fn ($promotions) => $promotions->count() === 12 && $promotions->total() === 13);
    }

    public function test_shop_with_no_live_deals_shows_an_empty_message(): void
    {
        $vendor = $this->vendor('New Shop');

        $this->get(route('stores.show', $vendor))
            ->assertOk()
            ->assertSee('This shop has no live deals right now.');
    }

    public function test_promotion_cards_link_to_the_shop_page(): void
    {
        $vendor = $this->vendor('Beirut Electronics');
        $this->promotion($vendor, 'Live Headphones');

        $this->get('/')
            ->assertOk()
            ->assertSee(route('stores.show', $vendor), false);
    }
}
