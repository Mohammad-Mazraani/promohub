<?php

namespace Tests\Feature\Vendor;

use App\Enums\PromotionStatus;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

// US-13: Vendor manages own promotions
class PromotionManagementTest extends TestCase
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

    private function promotion(
        Vendor $vendor,
        string $title,
        array $overrides = []
    ): Promotion {
        $category = Category::firstOrCreate(
            ['slug' => 'electronics'],
            [
                'name_en' => 'Electronics',
                'name_ar' => 'إلكترونيات',
                'name_fr' => 'Électronique',
                'is_active' => true,
            ]
        );

        return $vendor->promotions()->create(array_merge([
            'category_id' => $category->id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::random(8),
            'description' => 'Test promotion description.',
            'original_price' => 80,
            'discount_percent' => 25,
            'stock_quantity' => 15,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(7),
            'status' => 'active',
        ], $overrides));
    }

    private function updateData(
        Promotion $promotion,
        array $overrides = []
    ): array {
        return array_merge([
            'title' => $promotion->title,
            'description' => $promotion->description,
            'category_id' => $promotion->category_id,
            'original_price' => $promotion->original_price,
            'discount_percent' => $promotion->discount_percent,
            'stock_quantity' => $promotion->stock_quantity,
            'start_date' => $promotion->start_date->format('Y-m-d'),
            'end_date' => $promotion->end_date->format('Y-m-d'),
            'status' => 'active',
        ], $overrides);
    }

    public function test_vendor_sees_own_promotions_with_correct_filters_and_counts(): void
    {
        $this->withoutVite();

        $vendor = $this->vendor();
        $other = $this->vendor();

        $this->promotion($vendor, 'Own Mouse Offer');

        $this->promotion($vendor, 'Own Keyboard Offer', [
            'start_date' => now()->addDay(),
        ]);

        $this->promotion($vendor, 'Own Ended Offer', [
            'start_date' => now()->subDays(10),
            'end_date' => now()->subDay(),
        ]);

        $this->promotion($vendor, 'Own Charger Offer', [
            'stock_quantity' => 0,
        ]);

        $this->promotion($vendor, 'Own Speaker Draft', [
            'status' => 'draft',
        ]);

        $this->promotion($other, 'Other Vendor Offer');

        $this->actingAs($vendor->user)
            ->get(route('vendor.promotions.index'))
            ->assertOk()
            ->assertSee('Own Speaker Draft')
            ->assertDontSee('Other Vendor Offer')
            ->assertViewHas('counts', [
                'all' => 5,
                'active' => 1,
                'scheduled' => 1,
                'expired' => 2,
            ]);

        $this->get(route('vendor.promotions.index', [
            'status' => 'active',
        ]))
            ->assertSee('Own Mouse Offer')
            ->assertDontSee('Own Keyboard Offer');

        $this->get(route('vendor.promotions.index', [
            'status' => 'scheduled',
        ]))
            ->assertSee('Own Keyboard Offer')
            ->assertDontSee('Own Mouse Offer');

        $this->get(route('vendor.promotions.index', [
            'status' => 'expired',
        ]))
            ->assertSee('Own Ended Offer')
            ->assertSee('Own Charger Offer')
            ->assertSee('Sold out')
            ->assertDontSee('Own Mouse Offer');
    }

    public function test_vendor_can_open_own_edit_page(): void
    {
        $this->withoutVite();

        $vendor = $this->vendor();
        $promotion = $this->promotion($vendor, 'Gaming Mouse');

        $this->actingAs($vendor->user)
            ->get(route('vendor.promotions.edit', $promotion))
            ->assertOk()
            ->assertSee('Gaming Mouse');
    }

    public function test_vendor_can_update_own_promotion(): void
    {
        $vendor = $this->vendor();
        $other = $this->vendor();

        $promotion = $this->promotion($vendor, 'Gaming Mouse', [
            'image_path' => 'promotions/original.png',
        ]);

        $oldSlug = $promotion->slug;

        $data = $this->updateData($promotion, [
            'title' => 'Updated Mouse',
            'original_price' => 100,
            'discount_percent' => 30,
            'stock_quantity' => 20,
            'status' => 'inactive',
            'vendor_id' => $other->id,
            'sale_price' => 1,
        ]);

        $this->actingAs($vendor->user)
            ->patch(route('vendor.promotions.update', $promotion), $data)
            ->assertRedirect(route('vendor.promotions.index'))
            ->assertSessionHas('success');

        $promotion->refresh();

        $this->assertSame('Updated Mouse', $promotion->title);
        $this->assertSame('70.00', $promotion->sale_price);
        $this->assertSame(20, $promotion->stock_quantity);
        $this->assertSame(PromotionStatus::Inactive, $promotion->status);
        $this->assertSame($oldSlug, $promotion->slug);
        $this->assertEquals($vendor->id, $promotion->vendor_id);
        $this->assertSame(
            'promotions/original.png',
            $promotion->image_path
        );
    }

    public function test_vendor_can_replace_promotion_image(): void
    {
        Storage::fake('public');

        $vendor = $this->vendor();

        $oldImagePath = 'promotions/original.png';

        Storage::disk('public')->put($oldImagePath, 'Old image');

        $promotion = $this->promotion($vendor, 'Gaming Mouse', [
            'image_path' => $oldImagePath,
        ]);

        $data = $this->updateData($promotion, [
            'image' => UploadedFile::fake()->image('new.png'),
        ]);

        $this->actingAs($vendor->user)
            ->patch(route('vendor.promotions.update', $promotion), $data)
            ->assertSessionHas('success');

        $promotion->refresh();

        $this->assertNotSame($oldImagePath, $promotion->image_path);
        $this->assertNotNull($promotion->image_path);

        $this->assertTrue(
            Storage::disk('public')->exists($promotion->image_path)
        );

        $this->assertFalse(
            Storage::disk('public')->exists($oldImagePath)
        );
    }

    public function test_invalid_updates_are_rejected(): void
    {
        $vendor = $this->vendor();
        $promotion = $this->promotion($vendor, 'Gaming Mouse');

        $data = $this->updateData($promotion, [
            'discount_percent' => 120,
            'end_date' => today()->subDays(5)->toDateString(),
            'status' => 'blocked',
        ]);

        $this->actingAs($vendor->user)
            ->patch(route('vendor.promotions.update', $promotion), $data)
            ->assertSessionHasErrors([
                'discount_percent',
                'end_date',
                'status',
            ]);

        $this->assertSame(
            25,
            $promotion->refresh()->discount_percent
        );
    }

    public function test_vendor_cannot_manage_another_vendors_promotion(): void
    {
        $vendor = $this->vendor();
        $other = $this->vendor();

        $promotion = $this->promotion($other, 'Private Offer');

        $this->actingAs($vendor->user)
            ->get(route('vendor.promotions.edit', $promotion))
            ->assertForbidden();

        $this->patch(
            route('vendor.promotions.update', $promotion),
            $this->updateData($promotion)
        )->assertForbidden();

        $this->delete(
            route('vendor.promotions.destroy', $promotion)
        )->assertForbidden();

        $this->assertNotNull(Promotion::find($promotion->id));
    }

    public function test_unapproved_vendors_cannot_edit_or_delete_promotions(): void
    {
        foreach (['pending', 'rejected', 'suspended'] as $status) {
            $vendor = $this->vendor($status);
            $promotion = $this->promotion($vendor, 'Test Offer');

            $this->actingAs($vendor->user)
                ->get(route('vendor.promotions.edit', $promotion))
                ->assertForbidden();

            $this->patch(
                route('vendor.promotions.update', $promotion),
                $this->updateData($promotion)
            )->assertForbidden();

            $this->delete(
                route('vendor.promotions.destroy', $promotion)
            )->assertForbidden();
        }
    }

    public function test_vendor_cannot_reactivate_blocked_promotion(): void
    {
        $vendor = $this->vendor();

        $promotion = $this->promotion($vendor, 'Blocked Offer', [
            'status' => 'blocked',
        ]);

        $this->actingAs($vendor->user)
            ->patch(
                route('vendor.promotions.update', $promotion),
                $this->updateData($promotion)
            )
            ->assertForbidden();

        $this->assertSame(
            PromotionStatus::Blocked,
            $promotion->refresh()->status
        );
    }

    public function test_soft_delete_preserves_past_order_items(): void
    {
        $vendor = $this->vendor();
        $promotion = $this->promotion($vendor, 'Gaming Mouse');

        $client = User::factory()->create(['role' => 'client']);

        $orderId = DB::table('orders')->insertGetId([
            'order_number' => 'TEST-001',
            'client_id' => $client->id,
            'status' => 'completed',
            'subtotal' => 60,
            'total' => 60,
            'payment_status' => 'paid',
            'shipping_name' => 'Test Customer',
            'shipping_phone' => '70123456',
            'shipping_city' => 'Beirut',
            'shipping_address' => 'Test Address',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item = OrderItem::create([
            'order_id' => $orderId,
            'promotion_id' => $promotion->id,
            'vendor_id' => $vendor->id,
            'title' => $promotion->title,
            'unit_original_price' => 80,
            'discount_percent' => 25,
            'unit_price' => 60,
            'quantity' => 1,
            'line_total' => 60,
        ]);

        $this->actingAs($vendor->user)
            ->delete(route('vendor.promotions.destroy', $promotion))
            ->assertRedirect(route('vendor.promotions.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('promotions', [
            'id' => $promotion->id,
        ]);

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'promotion_id' => $promotion->id,
        ]);

        $this->assertNull(Promotion::find($promotion->id));

        $this->assertTrue(
            $item->fresh()->promotion->trashed()
        );
    }
}
