<?php

namespace Tests\Feature;

use App\Models\Promotion;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoImagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_every_demo_promotion_and_approved_shop_gets_a_picture(): void
    {
        $this->seed(DatabaseSeeder::class);

        $paths = Promotion::pluck('image_path')->merge(Vendor::approved()->pluck('logo_path'));

        $this->assertCount(8, $paths);
        foreach ($paths as $path) {
            $this->assertNotNull($path);
            Storage::disk('public')->assertExists($path);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('demo/promotions/wireless-earbuds.webp', false)
            ->assertSee('images/categories/food.webp', false);
    }

    public function test_an_uploaded_picture_is_never_replaced(): void
    {
        $this->seed(DatabaseSeeder::class);
        $promotion = Promotion::firstOrFail();
        $promotion->update(['image_path' => 'promotions/mine.jpg']);

        $this->seed(DemoImagesSeeder::class);

        $this->assertSame('promotions/mine.jpg', $promotion->refresh()->image_path);
    }
}
