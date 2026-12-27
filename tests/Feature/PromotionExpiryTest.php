<?php

namespace Tests\Feature;

use App\Enums\PromotionStatus;
use App\Models\Category;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

// US-14: Promotions expire automatically
class PromotionExpiryTest extends TestCase
{
    use RefreshDatabase;

    private Vendor $vendor;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create(['role' => 'vendor']);

        $this->vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Test Shop',
            'slug' => 'test-shop',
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

    private function promotion(string $status, $endDate, int $stock = 10): Promotion
    {
        return Promotion::create([
            'vendor_id' => $this->vendor->id,
            'category_id' => $this->category->id,
            'title' => 'Promo',
            'description' => 'Test promotion.',
            'slug' => 'promo-'.Str::lower(Str::random(6)),
            'original_price' => 100,
            'discount_percent' => 10,
            'stock_quantity' => $stock,
            'start_date' => now()->subDays(10),
            'end_date' => $endDate,
            'status' => $status,
        ]);
    }

    public function test_ended_promotions_are_marked_expired(): void
    {
        $ended = $this->promotion('active', now()->subMinute());
        $endedInactive = $this->promotion('inactive', now()->subDay());

        $this->artisan('promotions:expire')->assertSuccessful();

        $this->assertSame(PromotionStatus::Expired, $ended->fresh()->status);
        $this->assertSame(PromotionStatus::Expired, $endedInactive->fresh()->status);
    }

    public function test_sold_out_promotions_are_marked_expired(): void
    {
        $soldOut = $this->promotion('active', now()->addWeek(), stock: 0);

        $this->artisan('promotions:expire')->assertSuccessful();

        $this->assertSame(PromotionStatus::Expired, $soldOut->fresh()->status);
    }

    public function test_running_drafts_and_blocked_promotions_are_not_touched(): void
    {
        $running = $this->promotion('active', now()->addWeek());
        $draft = $this->promotion('draft', now()->subDay());
        $blocked = $this->promotion('blocked', now()->subDay());

        $this->artisan('promotions:expire')->assertSuccessful();

        $this->assertSame(PromotionStatus::Active, $running->fresh()->status);
        $this->assertSame(PromotionStatus::Draft, $draft->fresh()->status);
        $this->assertSame(PromotionStatus::Blocked, $blocked->fresh()->status);
    }

    public function test_expired_promotions_leave_the_public_catalogue(): void
    {
        $ended = $this->promotion('active', now()->subMinute());
        $running = $this->promotion('active', now()->addWeek());

        $this->artisan('promotions:expire');

        $visible = Promotion::visible()->pluck('id');

        $this->assertFalse($visible->contains($ended->id));
        $this->assertTrue($visible->contains($running->id));
    }

    public function test_command_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command ?? '', 'promotions:expire'));

        $this->assertNotNull($event, 'promotions:expire is not scheduled');
        $this->assertSame('* * * * *', $event->expression);
    }
}
