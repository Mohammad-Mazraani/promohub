<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate:fresh --seed
     * Every account's password is: password
     */
    public function run(): void
    {
        // ---- One user per role (already verified, so they skip the email step) ----
        $admin = $this->user('Admin', 'admin@promohub.test', 'admin');
        $this->user('Client', 'client@promohub.test', 'client');
        $this->user('Delivery Manager', 'delivery@promohub.test', 'delivery');

        // ---- Two approved vendors (to test multi-vendor checkout) + one pending ----
        $vendorA = $this->vendor('Vendor A', 'vendor@promohub.test', 'Beirut Electronics', 'approved', $admin->id, 'Beirut');
        $vendorB = $this->vendor('Vendor B', 'vendor2@promohub.test', 'Cedar Fashion', 'approved', $admin->id, 'Jounieh');
        $this->vendor('Pending Vendor', 'pending@promohub.test', 'New Shop', 'pending', null, 'Tripoli');

        // ---- Categories ----
        $categories = [];
        foreach ([
            ['Electronics', 'إلكترونيات', 'Électronique'],
            ['Clothing', 'ملابس', 'Vêtements'],
            ['Food', 'طعام', 'Alimentation'],
            ['Beauty', 'جمال', 'Beauté'],
        ] as $i => [$en, $ar, $fr]) {
            $categories[$en] = Category::create([
                'name_en' => $en,
                'name_ar' => $ar,
                'name_fr' => $fr,
                'slug' => Str::slug($en),
                'sort_order' => $i,
            ]);
        }

        // ---- Settings ----
        Setting::setValue('site_name', 'PromoHub');
        Setting::setValue('delivery_fee', '5.00');
        Setting::setValue('tax_rate', '0');
        Setting::setValue('cod_enabled', '1');
        Setting::setValue('online_payment_enabled', '0');

        // ---- A few active promotions from both vendors ----
        $this->promotion($vendorA, $categories['Electronics'], 'Wireless Earbuds', 80, 25, 15, true);
        $this->promotion($vendorA, $categories['Electronics'], 'Phone Charger 30W', 25, 20, 40);
        $this->promotion($vendorA, $categories['Electronics'], 'Bluetooth Speaker', 60, 30, 10);
        $this->promotion($vendorB, $categories['Clothing'], 'Winter Jacket', 120, 40, 8, true);
        $this->promotion($vendorB, $categories['Clothing'], 'Cotton T-Shirt', 20, 15, 50);
        $this->promotion($vendorB, $categories['Beauty'], 'Perfume 100ml', 90, 35, 12);

        // ---- A third shop with food deals, then the pictures of all demo deals and shops ----
        $this->call(DemoFoodSeeder::class);
    }

    private function user(string $name, string $email, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password', // hashed automatically by the 'hashed' cast
            'role' => $role,
            'email_verified_at' => now(),
        ]);
    }

    private function vendor(string $name, string $email, string $shop, string $status, ?int $approvedBy = null, ?string $city = null): Vendor
    {
        $user = $this->user($name, $email, 'vendor');

        return Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $shop,
            'slug' => Str::slug($shop),
            'description' => "Demo shop: $shop",
            'city' => $city,
            'status' => $status,
            'approved_at' => $status === 'approved' ? now() : null,
            'approved_by' => $status === 'approved' ? $approvedBy : null,
        ]);
    }

    private function promotion(Vendor $vendor, Category $category, string $title, float $price, int $discount, int $stock, bool $featured = false): Promotion
    {
        return Promotion::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'title' => $title,
            'slug' => Str::slug($title) . '-' . Str::lower(Str::random(5)),
            'description' => "Demo promotion: $title",
            'original_price' => $price,
            'discount_percent' => $discount,
            'stock_quantity' => $stock,
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
            'status' => 'active',
            'is_featured' => $featured,
        ]);
    }
}
