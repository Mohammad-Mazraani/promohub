<?php

namespace Tests\Feature;

use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoFoodSeeder;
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

        $this->assertCount(12, $paths); // 9 promotions + 3 approved shops
        foreach ($paths as $path) {
            $this->assertNotNull($path);
            Storage::disk('public')->assertExists($path);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('demo/promotions/wireless-earbuds.webp', false)
            ->assertSee('images/categories/food.webp', false);
    }

    public function test_food_category_has_deals_and_the_food_seeder_can_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoFoodSeeder::class);

        $this->assertSame(9, Promotion::count());
        $this->assertSame(1, User::where('email', 'vendor3@promohub.test')->count());

        $this->get(route('catalogue.index', ['category' => 'food']))
            ->assertOk()
            ->assertSee('Olive Oil 1L')
            ->assertSee('Mountain Honey 500g')
            ->assertSee('Arabic Coffee 500g')
            ->assertViewHas('promotions', fn ($promotions) => $promotions->total() === 3);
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
