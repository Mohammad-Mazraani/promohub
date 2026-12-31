<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * A third demo shop with food deals, so the Food category is not empty.
 * Safe on an existing database and safe to run again.
 *
 * php artisan db:seed --class=DemoFoodSeeder
 */
class DemoFoodSeeder extends Seeder
{
    public function run(): void
    {
        $food = Category::where('slug', 'food')->first();

        if (! $food) {
            $this->command?->warn('No category with the slug "food": the food deals were not added.');

            return;
        }

        $user = User::firstOrCreate(['email' => 'vendor3@promohub.test'], [
            'name' => 'Vendor C',
            'password' => 'password', // hashed automatically by the 'hashed' cast
            'role' => 'vendor',
            'email_verified_at' => now(),
        ]);

        $vendor = Vendor::firstOrCreate(['user_id' => $user->id], [
            'shop_name' => 'Bekaa Pantry',
            'slug' => 'bekaa-pantry',
            'description' => 'Demo shop: Bekaa Pantry',
            'city' => 'Zahle',
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => User::where('role', 'admin')->value('id'),
        ]);

        foreach ([
            ['Olive Oil 1L', 18, 20, 30],
            ['Mountain Honey 500g', 25, 30, 20],
            ['Arabic Coffee 500g', 14, 25, 40],
        ] as [$title, $price, $discount, $stock]) {
            if (Promotion::withTrashed()->where('vendor_id', $vendor->id)->where('title', $title)->exists()) {
                continue;
            }

            Promotion::create([
                'vendor_id' => $vendor->id,
                'category_id' => $food->id,
                'title' => $title,
                'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
                'description' => "Demo promotion: $title",
                'original_price' => $price,
                'discount_percent' => $discount,
                'stock_quantity' => $stock,
                'start_date' => now()->subDay(),
                'end_date' => now()->addMonth(),
                'status' => 'active',
            ]);
        }

        $this->call(DemoImagesSeeder::class);
    }
}
