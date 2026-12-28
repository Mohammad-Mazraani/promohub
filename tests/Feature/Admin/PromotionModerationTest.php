<?php

namespace Tests\Feature\Admin;

use App\Enums\PromotionStatus;
use App\Models\Category;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// US-19: the admin blocks or features any promotion
class PromotionModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Vendor $vendor;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);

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
            'description' => 'Test promotion.',
            'original_price' => 100,
            'discount_percent' => 20,
            'stock_quantity' => 10,
            'start_date' => now()->subDay(),
            'end_date' => now()->addWeek(),
            'status' => 'active',
        ], $overrides));
    }

    public function test_admin_sees_all_promotions_with_tab_counts_and_search(): void
    {
        $this->withoutVite();

        $this->promotion(['title' => 'Wireless Headphones']);
        $this->promotion(['title' => 'Gaming Mouse', 'status' => 'blocked']);
        $this->promotion(['title' => 'Smart Watch', 'is_featured' => true, 'featured_order' => 1]);

        $this->actingAs($this->admin)
            ->get(route('admin.promotions.index'))
            ->assertOk()
            ->assertSee('Wireless Headphones')
            ->assertSee('Gaming Mouse')
            ->assertSee('Smart Watch')
            ->assertViewHas('counts', ['all' => 3, 'active' => 2, 'featured' => 1, 'blocked' => 1]);

        $this->actingAs($this->admin)
            ->get(route('admin.promotions.index', ['tab' => 'blocked']))
            ->assertSee('Gaming Mouse')
            ->assertDontSee('Wireless Headphones');

        $this->actingAs($this->admin)
            ->get(route('admin.promotions.index', ['q' => 'watch']))
            ->assertSee('Smart Watch')
            ->assertDontSee('Gaming Mouse');
    }

    public function test_blocking_hides_the_promotion_and_removes_it_from_the_home_page(): void
    {
        $promotion = $this->promotion(['is_featured' => true, 'featured_order' => 1]);

        $this->assertTrue(Promotion::visible()->whereKey($promotion->id)->exists());

        $this->actingAs($this->admin)
            ->patch(route('admin.promotions.block', $promotion))
            ->assertRedirect()
            ->assertSessionHas('success');

        $promotion->refresh();
        $this->assertSame(PromotionStatus::Blocked, $promotion->status);
        $this->assertFalse($promotion->is_featured);
        $this->assertNull($promotion->featured_order);
        $this->assertFalse(Promotion::visible()->whereKey($promotion->id)->exists());
    }

    public function test_vendor_cannot_reactivate_a_blocked_promotion(): void
    {
        $promotion = $this->promotion(['status' => 'blocked']);

        $this->actingAs($this->vendor->user)
            ->get(route('vendor.promotions.edit', $promotion))
            ->assertForbidden();

        $this->actingAs($this->vendor->user)
            ->patch(route('vendor.promotions.update', $promotion), ['status' => 'active'])
            ->assertForbidden();

        $this->assertSame(PromotionStatus::Blocked, $promotion->fresh()->status);
    }

    public function test_unblocking_returns_the_promotion_to_inactive(): void
    {
        $promotion = $this->promotion(['status' => 'blocked']);

        $this->actingAs($this->admin)
            ->patch(route('admin.promotions.unblock', $promotion))
            ->assertRedirect();

        $this->assertSame(PromotionStatus::Inactive, $promotion->fresh()->status);
    }

    public function test_featuring_adds_the_promotion_at_the_end_of_the_home_page_order(): void
    {
        $this->promotion(['is_featured' => true, 'featured_order' => 4]);
        $promotion = $this->promotion();

        $this->actingAs($this->admin)
            ->patch(route('admin.promotions.feature', $promotion))
            ->assertRedirect();

        $promotion->refresh();
        $this->assertTrue($promotion->is_featured);
        $this->assertSame(5, $promotion->featured_order);
    }

    public function test_a_blocked_promotion_cannot_be_featured(): void
    {
        $promotion = $this->promotion(['status' => 'blocked']);

        $this->actingAs($this->admin)
            ->patch(route('admin.promotions.feature', $promotion))
            ->assertSessionHas('error');

        $this->assertFalse($promotion->fresh()->is_featured);
    }

    public function test_admin_sets_the_order_and_the_featured_scope_follows_it(): void
    {
        $first = $this->promotion(['title' => 'First', 'is_featured' => true, 'featured_order' => 1]);
        $second = $this->promotion(['title' => 'Second', 'is_featured' => true, 'featured_order' => 2]);

        $this->actingAs($this->admin)
            ->patch(route('admin.promotions.order', $first), ['featured_order' => 3])
            ->assertSessionHas('success');

        $this->assertSame(
            [$second->id, $first->id],
            Promotion::featured()->pluck('id')->all()
        );
    }

    public function test_order_must_be_a_positive_number(): void
    {
        $promotion = $this->promotion(['is_featured' => true, 'featured_order' => 1]);

        $this->actingAs($this->admin)
            ->patch(route('admin.promotions.order', $promotion), ['featured_order' => 0])
            ->assertSessionHasErrors('featured_order');

        $this->assertSame(1, $promotion->fresh()->featured_order);
    }

    public function test_unfeaturing_removes_it_from_the_home_page(): void
    {
        $promotion = $this->promotion(['is_featured' => true, 'featured_order' => 1]);

        $this->actingAs($this->admin)
            ->patch(route('admin.promotions.unfeature', $promotion))
            ->assertRedirect();

        $this->assertFalse($promotion->fresh()->is_featured);
        $this->assertSame(0, Promotion::featured()->count());
    }

    public function test_non_admins_cannot_open_or_use_the_page(): void
    {
        $promotion = $this->promotion();

        foreach (['vendor', 'client', 'delivery'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('admin.promotions.index'))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.promotions.block', $promotion))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.promotions.feature', $promotion))->assertForbidden();
        }

        $this->assertSame(PromotionStatus::Active, $promotion->fresh()->status);
        $this->assertFalse($promotion->fresh()->is_featured);
    }
}
