<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->string('slug', 170)->unique();
            $table->text('description');
            $table->decimal('original_price', 10, 2);
            $table->unsignedTinyInteger('discount_percent');
            // Computed by the database. Never set it in code or forms.
            $table->decimal('sale_price', 10, 2)
                ->storedAs('ROUND(original_price * (100 - discount_percent) / 100, 2)');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->string('image_path')->nullable();
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->enum('status', ['draft', 'active', 'inactive', 'expired', 'blocked'])->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('featured_order')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'end_date']);
            $table->index(['category_id', 'status']);
            $table->index(['vendor_id', 'status']);
            $table->index(['is_featured', 'featured_order']);
            $table->index('discount_percent');
            $table->index('sale_price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
