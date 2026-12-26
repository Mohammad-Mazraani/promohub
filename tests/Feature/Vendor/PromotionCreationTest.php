<?php

namespace Tests\Feature\Vendor;

use App\Models\Category;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Promotion;
use App\Enums\PromotionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// US-12: Vendor creates a promotion
class PromotionCreationTest extends TestCase
{
    use RefreshDatabase;

    private function vendor(string $status = 'approved'): Vendor
    {
        $user = User::factory()->create(['role' => 'vendor']);

        return Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Test Shop',
            'slug' => 'test-shop-'.$user->id,
            'status' => $status,
        ]);
    }

    private function promotionData(): array
    {
        $category = Category::create([
            'name_en' => 'Electronics',
            'name_ar' => 'إلكترونيات',
            'name_fr' => 'Électronique',
            'slug' => 'electronics',
            'is_active' => true,
        ]);

        return [
            'category_id' => $category->id,
            'title' => 'Bluetooth Speaker',
            'description' => 'Portable wireless speaker.',
            'original_price' => 80,
            'discount_percent' => 25,
            'stock_quantity' => 15,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
            'status' => 'draft',
        ];
    }

    public function test_approved_vendor_can_open_creation_page(): void
    {
        $this->withoutVite();

        $vendor = $this->vendor();

        $this->actingAs($vendor->user)
            ->get(route('vendor.promotions.create'))
            ->assertOk()
            ->assertSee('Create promotion');
    }

    public function test_vendor_can_save_a_draft(): void
    {
        $vendor = $this->vendor();
        $data = $this->promotionData();

        $this->actingAs($vendor->user)
            ->post(route('vendor.promotions.store'), $data)
            ->assertRedirect(route('vendor.promotions.create'))
            ->assertSessionHas('success');

        $promotion = Promotion::firstOrFail();

        $this->assertEquals($vendor->id, $promotion->vendor_id);
        $this->assertSame(PromotionStatus::Draft, $promotion->status);
        $this->assertSame('60.00', $promotion->sale_price);
    }

    public function test_vendor_can_publish_with_an_image(): void
    {
        Storage::fake('public');

        $vendor = $this->vendor();
        $data = $this->promotionData();

        $data['status'] = 'active';
        $data['image'] = UploadedFile::fake()->image('speaker.png');

        $this->actingAs($vendor->user)
            ->post(route('vendor.promotions.store'), $data)
            ->assertSessionHas('success');

        $promotion = Promotion::firstOrFail();

        $this->assertSame(PromotionStatus::Active, $promotion->status);

        $this->assertNotNull($promotion->image_path);

        $this->assertTrue(
            Storage::disk('public')->exists($promotion->image_path)
        );
    }

    public function test_promotion_requires_mandatory_fields(): void
    {
        $vendor = $this->vendor();

        $this->actingAs($vendor->user)
            ->post(route('vendor.promotions.store'), [])
            ->assertSessionHasErrors([
                'title',
                'description',
                'category_id',
                'original_price',
                'discount_percent',
                'stock_quantity',
                'start_date',
                'end_date',
                'status',
            ]);

        $this->assertDatabaseCount('promotions', 0);
    }

    public function test_invalid_discount_and_dates_are_rejected(): void
    {
        $vendor = $this->vendor();
        $data = $this->promotionData();

        $data['discount_percent'] = 120;
        $data['end_date'] = today()->subDay()->toDateString();

        $this->actingAs($vendor->user)
            ->post(route('vendor.promotions.store'), $data)
            ->assertSessionHasErrors([
                'discount_percent',
                'end_date',
            ]);

        $this->assertDatabaseCount('promotions', 0);
    }

    public function test_unapproved_vendors_cannot_create_promotions(): void
    {
        $data = $this->promotionData();

        foreach (['pending', 'rejected', 'suspended'] as $status) {
            $vendor = $this->vendor($status);

            $this->actingAs($vendor->user)
                ->get(route('vendor.promotions.create'))
                ->assertForbidden();

            $this->actingAs($vendor->user)
                ->post(route('vendor.promotions.store'), $data)
                ->assertForbidden();
        }

        $this->assertDatabaseCount('promotions', 0);
    }

    public function test_vendor_cannot_manipulate_price_or_ownership(): void
    {
        $vendor = $this->vendor();
        $otherVendor = $this->vendor();
        $data = $this->promotionData();

        $data['vendor_id'] = $otherVendor->id;
        $data['sale_price'] = 1;
        $data['is_featured'] = true;

        $this->actingAs($vendor->user)
            ->post(route('vendor.promotions.store'), $data)
            ->assertSessionHas('success');

        $promotion = Promotion::firstOrFail();

        $this->assertEquals($vendor->id, $promotion->vendor_id);
        $this->assertSame('60.00', $promotion->sale_price);
        $this->assertFalse($promotion->is_featured);
    }

    public function test_oversized_image_is_rejected(): void
    {
        $vendor = $this->vendor();
        $data = $this->promotionData();

        $data['image'] = UploadedFile::fake()
            ->image('speaker.png')
            ->size(2049);

        $this->actingAs($vendor->user)
            ->post(route('vendor.promotions.store'), $data)
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('promotions', 0);
    }
}
