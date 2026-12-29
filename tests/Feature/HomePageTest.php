<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// US-15: Public home page
class HomePageTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Vendor $vendor;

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

        $this->vendor = Vendor::create([
            'user_id' => User::factory()->create([
                'role' => 'vendor',
            ])->id,
            'shop_name' => 'Test Shop',
            'slug' => 'test-shop',
            'status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    private function promotion(
        string $title,
        array $overrides = []
    ): Promotion {
        return Promotion::create(array_merge([
            'vendor_id' => $this->vendor->id,
            'category_id' => $this->category->id,
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => 'Test promotion.',
            'original_price' => 100,
            'discount_percent' => 20,
            'stock_quantity' => 10,
            'start_date' => now()->subDay(),
            'end_date' => now()->addWeek(),
            'status' => 'active',
        ], $overrides));
    }

    public function test_guest_can_open_home_page(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_only_visible_promotions_are_displayed(): void
    {
        $this->promotion('Live Headphones');

        $this->promotion('Draft Speaker', [
            'status' => 'draft',
        ]);

        $this->promotion('Blocked Charger', [
            'status' => 'blocked',
            'is_featured' => true,
        ]);

        $this->promotion('Ended Camera', [
            'end_date' => now()->subMinute(),
        ]);

        $this->promotion('Sold Out Mouse', [
            'stock_quantity' => 0,
        ]);

        $this->promotion('Scheduled Laptop', [
            'start_date' => now()->addDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Live Headphones')
            ->assertDontSee('Draft Speaker')
            ->assertDontSee('Blocked Charger')
            ->assertDontSee('Ended Camera')
            ->assertDontSee('Sold Out Mouse')
            ->assertDontSee('Scheduled Laptop');
    }

    public function test_featured_promotions_appear_first_in_admin_order(): void
    {
        $this->promotion('Regular Speaker');

        $this->promotion('Featured Jacket', [
            'is_featured' => true,
            'featured_order' => 2,
        ]);

        $this->promotion('Featured Earbuds', [
            'is_featured' => true,
            'featured_order' => 1,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'Featured Earbuds',
                'Featured Jacket',
                'Regular Speaker',
            ]);
    }

    public function test_only_active_categories_are_displayed(): void
    {
        Category::create([
            'name_en' => 'Hidden Category',
            'name_ar' => 'فئة مخفية',
            'name_fr' => 'Catégorie masquée',
            'slug' => 'hidden-category',
            'is_active' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Electronics')
            ->assertDontSee('Hidden Category');
    }

    public function test_promotions_from_unapproved_vendors_are_hidden(): void
    {
        $this->promotion('Approved Shop Deal');

        $this->vendor->update([
            'status' => 'suspended',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Approved Shop Deal');
    }

    public function test_promotions_in_hidden_categories_are_hidden(): void
    {
        $this->promotion('Hidden Category Deal');

        $this->category->update([
            'is_active' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Hidden Category Deal');
    }

    public function test_category_links_open_filtered_catalogue(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(
                route('catalogue.index', [
                    'category' => $this->category->slug,
                ]),
                false
            );
    }

    public function test_browse_all_deals_button_links_to_catalogue(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(
                'href="'.route('catalogue.index').'"',
                false
            )
            ->assertSee('Browse all deals');
    }

    public function test_public_navigation_links_to_categories_and_vendors(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('home').'#categories', false)
            ->assertSee(route('catalogue.index').'#vendor', false);
    }

    public function test_ending_soon_link_opens_sorted_catalogue(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(
                route('catalogue.index', ['sort' => 'ending']),
                false
            );
    }

    public function test_client_can_see_cart_link(): void
    {
        /** @var User $client */
        $client = User::factory()->create([
            'role' => 'client',
        ]);

        $this->actingAs($client)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('cart.index'), false);
    }
}
