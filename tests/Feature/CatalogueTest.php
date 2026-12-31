<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// US-16: Public promotion catalogue.
class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->category = $this->category('Electronics');
        $this->vendor = $this->vendor('Beirut Electronics');
    }

    private function category(
        string $name,
        bool $active = true
    ): Category {
        return Category::create([
            'name_en' => $name,
            'name_ar' => $name,
            'name_fr' => $name,
            'slug' => Str::slug($name),
            'is_active' => $active,
        ]);
    }

    private function vendor(
        string $name,
        string $status = 'approved'
    ): Vendor {
        return Vendor::create([
            'user_id' => User::factory()->create([
                'role' => 'vendor',
            ])->id,
            'shop_name' => $name,
            'slug' => Str::slug($name),
            'status' => $status,
            'approved_at' => $status === 'approved'
                ? now()
                : null,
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
            'slug' => Str::slug($title).'-'.Str::random(5),
            'description' => 'Test promotion.',
            'original_price' => 100,
            'discount_percent' => 20,
            'stock_quantity' => 10,
            'start_date' => now()->subDay(),
            'end_date' => now()->addWeek(),
            'status' => 'active',
        ], $overrides));
    }

    public function test_guest_can_open_catalogue(): void
    {
        $this->get(route('catalogue.index'))
            ->assertOk();
    }

    public function test_only_visible_promotions_are_displayed(): void
    {
        $this->promotion('Visible Deal');

        $this->promotion('Draft Deal', [
            'status' => 'draft',
        ]);

        $this->promotion('Blocked Deal', [
            'status' => 'blocked',
        ]);

        $this->promotion('Ended Deal', [
            'end_date' => now()->subMinute(),
        ]);

        $this->promotion('Future Deal', [
            'start_date' => now()->addDay(),
        ]);

        $this->promotion('Sold Out Deal', [
            'stock_quantity' => 0,
        ]);

        $hidden = $this->category('Hidden Category', false);

        $this->promotion('Hidden Category Deal', [
            'category_id' => $hidden->id,
        ]);

        $pending = $this->vendor('Pending Shop', 'pending');

        $this->promotion('Pending Vendor Deal', [
            'vendor_id' => $pending->id,
        ]);

        $deleted = $this->promotion('Deleted Deal');
        $deleted->delete();

        $this->get(route('catalogue.index'))
            ->assertOk()
            ->assertSee('Visible Deal')
            ->assertDontSee('Draft Deal')
            ->assertDontSee('Blocked Deal')
            ->assertDontSee('Ended Deal')
            ->assertDontSee('Future Deal')
            ->assertDontSee('Sold Out Deal')
            ->assertDontSee('Hidden Category Deal')
            ->assertDontSee('Pending Vendor Deal')
            ->assertDontSee('Deleted Deal');
    }

    public function test_category_filter_works(): void
    {
        $clothing = $this->category('Clothing');

        $this->promotion('Headphones');

        $this->promotion('Winter Jacket', [
            'category_id' => $clothing->id,
        ]);

        $this->get(route('catalogue.index', [
            'category' => 'electronics',
        ]))
            ->assertOk()
            ->assertSee('Headphones')
            ->assertDontSee('Winter Jacket');
    }

    public function test_vendor_filter_works(): void
    {
        $other = $this->vendor('Cedar Fashion');

        $this->promotion('Wireless Speaker');

        $this->promotion('Cotton Shirt', [
            'vendor_id' => $other->id,
        ]);

        $this->get(route('catalogue.index', [
            'vendor' => $this->vendor->slug,
        ]))
            ->assertOk()
            ->assertSee('Wireless Speaker')
            ->assertDontSee('Cotton Shirt');
    }

    public function test_minimum_discount_filter_works(): void
    {
        $this->promotion('High Discount Deal', [
            'discount_percent' => 40,
        ]);

        $this->promotion('Low Discount Deal', [
            'discount_percent' => 10,
        ]);

        $this->get(route('catalogue.index', [
            'min_discount' => 30,
        ]))
            ->assertOk()
            ->assertSee('High Discount Deal')
            ->assertDontSee('Low Discount Deal');
    }

    public function test_price_range_filters_sale_price(): void
    {
        $this->promotion('Affordable Deal', [
            'original_price' => 100,
            'discount_percent' => 50,
        ]);

        $this->promotion('Expensive Deal', [
            'original_price' => 200,
            'discount_percent' => 20,
        ]);

        $this->promotion('Cheap Deal', [
            'original_price' => 20,
            'discount_percent' => 50,
        ]);

        $this->get(route('catalogue.index', [
            'min_price' => 40,
            'max_price' => 60,
        ]))
            ->assertOk()
            ->assertSee('Affordable Deal')
            ->assertDontSee('Expensive Deal')
            ->assertDontSee('Cheap Deal');
    }

    public function test_filters_can_be_combined(): void
    {
        $otherCategory = $this->category('Clothing');
        $otherVendor = $this->vendor('Other Shop');

        $this->promotion('Matching Deal', [
            'discount_percent' => 40,
        ]);

        $this->promotion('Wrong Category Deal', [
            'category_id' => $otherCategory->id,
            'discount_percent' => 40,
        ]);

        $this->promotion('Wrong Vendor Deal', [
            'vendor_id' => $otherVendor->id,
            'discount_percent' => 40,
        ]);

        $this->promotion('Wrong Discount Deal', [
            'discount_percent' => 10,
        ]);

        $this->promotion('Wrong Price Deal', [
            'original_price' => 500,
            'discount_percent' => 40,
        ]);

        $this->get(route('catalogue.index', [
            'category' => $this->category->slug,
            'vendor' => $this->vendor->slug,
            'min_discount' => 30,
            'min_price' => 50,
            'max_price' => 100,
        ]))
            ->assertOk()
            ->assertSee('Matching Deal')
            ->assertDontSee('Wrong Category Deal')
            ->assertDontSee('Wrong Vendor Deal')
            ->assertDontSee('Wrong Discount Deal')
            ->assertDontSee('Wrong Price Deal');
    }

    public function test_sorting_by_highest_discount(): void
    {
        $this->promotion('Small Discount', [
            'discount_percent' => 10,
        ]);

        $this->promotion('Large Discount', [
            'discount_percent' => 50,
        ]);

        $this->get(route('catalogue.index', [
            'sort' => 'discount',
        ]))
            ->assertOk()
            ->assertSeeInOrder([
                'Large Discount',
                'Small Discount',
            ]);
    }

    public function test_sorting_by_lowest_price(): void
    {
        $this->promotion('Higher Price Deal', [
            'original_price' => 200,
        ]);

        $this->promotion('Lower Price Deal', [
            'original_price' => 50,
        ]);

        $this->get(route('catalogue.index', [
            'sort' => 'price',
        ]))
            ->assertOk()
            ->assertSeeInOrder([
                'Lower Price Deal',
                'Higher Price Deal',
            ]);
    }

    public function test_sorting_by_ending_soonest(): void
    {
        $this->promotion('Later Ending Deal', [
            'end_date' => now()->addWeek(),
        ]);

        $this->promotion('Soon Ending Deal', [
            'end_date' => now()->addDay(),
        ]);

        $this->get(route('catalogue.index', [
            'sort' => 'ending',
        ]))
            ->assertOk()
            ->assertSeeInOrder([
                'Soon Ending Deal',
                'Later Ending Deal',
            ]);
    }

    public function test_sorting_by_newest(): void
    {
        $old = $this->promotion('Older Deal');

        $old->created_at = now()->subDays(3);
        $old->save();

        $this->promotion('Newest Deal');

        $this->get(route('catalogue.index', [
            'sort' => 'newest',
        ]))
            ->assertOk()
            ->assertSeeInOrder([
                'Newest Deal',
                'Older Deal',
            ]);
    }

    public function test_pagination_displays_twelve_per_page(): void
    {
        foreach (range(1, 13) as $i) {
            $this->promotion("Promotion $i");
        }

        $this->get(route('catalogue.index'))
            ->assertOk()
            ->assertViewHas('promotions', fn ($promotions) => $promotions->count() === 12
                && $promotions->total() === 13
            );

        $this->get(route('catalogue.index', [
            'page' => 2,
        ]))
            ->assertOk()
            ->assertViewHas('promotions', fn ($promotions) => $promotions->count() === 1
            );
    }

    public function test_pagination_preserves_filters(): void
    {
        foreach (range(1, 13) as $i) {
            $this->promotion("Filtered Deal $i");
        }

        $this->get(route('catalogue.index', [
            'category' => $this->category->slug,
            'min_discount' => 20,
            'sort' => 'price',
        ]))
            ->assertOk()
            ->assertViewHas('promotions', function ($promotions) {
                $url = $promotions->nextPageUrl();

                return $url !== null
                    && str_contains($url, 'category=electronics')
                    && str_contains($url, 'min_discount=20')
                    && str_contains($url, 'sort=price')
                    && str_contains($url, 'page=2');
            });
    }

    public function test_header_search_finds_promotions_by_title_or_shop(): void
    {
        $fashion = $this->vendor('Cedar Fashion');
        $phone = $this->promotion('Phone Case');
        $scarf = $this->promotion('Winter Scarf', ['vendor_id' => $fashion->id]);
        $this->promotion('Phone Charger', ['status' => 'draft']);

        foreach (['phone' => $phone, 'cedar' => $scarf] as $search => $expected) {
            $this->get(route('catalogue.index', ['q' => $search]))
                ->assertOk()
                ->assertViewHas('promotions', fn ($promotions) => $promotions->pluck('id')->all() === [$expected->id]);
        }
    }

    public function test_search_works_together_with_filters_and_stays_in_the_form(): void
    {
        $this->promotion('Phone Case', ['discount_percent' => 10]);
        $best = $this->promotion('Phone Stand', ['discount_percent' => 50]);

        $this->get(route('catalogue.index', ['q' => 'Phone', 'min_discount' => 40]))
            ->assertOk()
            ->assertSee('<input type="hidden" name="q" value="Phone">', false)
            ->assertViewHas('promotions', fn ($promotions) => $promotions->pluck('id')->all() === [$best->id]);
    }

    public function test_empty_results_are_handled(): void
    {
        $this->promotion('Electronics Deal');

        $this->get(route('catalogue.index', [
            'category' => 'food',
        ]))
            ->assertOk()
            ->assertViewHas('promotions', fn ($promotions) => $promotions->total() === 0
            )
            ->assertDontSee('Electronics Deal');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->get(route('catalogue.index', [
            'min_discount' => 150,
            'min_price' => -10,
            'sort' => 'invalid',
        ]))
            ->assertRedirect(route('catalogue.index'))
            ->assertSessionHasErrors([
                'min_discount',
                'min_price',
                'sort',
            ]);
    }

    public function test_invalid_price_range_is_rejected(): void
    {
        $this->get(route('catalogue.index', [
            'min_price' => 100,
            'max_price' => 20,
        ]))
            ->assertRedirect(route('catalogue.index'))
            ->assertSessionHasErrors('max_price');
    }
}
