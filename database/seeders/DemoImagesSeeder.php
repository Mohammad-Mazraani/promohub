<?php

namespace Database\Seeders;

use App\Models\Promotion;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Adds pictures to the demo promotions and shops that have none.
 * Safe on an existing database: it never deletes data or replaces a picture.
 *
 * php artisan db:seed --class=DemoImagesSeeder
 */
class DemoImagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Promotion::whereNull('image_path')->get() as $promotion) {
            $path = $this->copy('promotions', Str::slug($promotion->title));

            if ($path) {
                $promotion->update(['image_path' => $path]);
            }
        }

        foreach (Vendor::whereNull('logo_path')->get() as $vendor) {
            $path = $this->copy('logos', $vendor->slug);

            if ($path) {
                $vendor->update(['logo_path' => $path]);
            }
        }
    }

    // Copies the demo picture to the public disk; null when there is none with this name
    private function copy(string $folder, string $name): ?string
    {
        $source = database_path("seeders/images/{$folder}/{$name}.webp");

        if (! is_file($source)) {
            return null;
        }

        $path = "demo/{$folder}/{$name}.webp";
        Storage::disk('public')->put($path, file_get_contents($source));

        return $path;
    }
}
