<?php

namespace App\Models;

use App\Enums\PromotionStatus;
use App\Enums\VendorStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Promotion extends Model
{
    use HasFactory, SoftDeletes;

    // sale_price is NOT here: the database computes it.
    protected $fillable = [
        'vendor_id',
        'category_id',
        'title',
        'slug',
        'description',
        'original_price',
        'discount_percent',
        'stock_quantity',
        'image_path',
        'start_date',
        'end_date',
        'status',
        'is_featured',
        'featured_order',
    ];

    protected function casts(): array
    {
        return [
            'original_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'discount_percent' => 'integer',
            'stock_quantity' => 'integer',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'status' => PromotionStatus::class,
            'is_featured' => 'boolean',
        ];
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Rule 2 of the ERD: visible in the catalogue only when active, inside its dates,
     * in stock, from an approved vendor and in an active category.
     * Usage: Promotion::visible()->get()
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', PromotionStatus::Active)
            ->where('start_date', '<=', now())
            ->where('end_date', '>', now())
            ->where('stock_quantity', '>', 0)
            ->whereHas('vendor', fn (Builder $q) => $q->where('status', VendorStatus::Approved))
            ->whereHas('category', fn (Builder $q) => $q->where('is_active', true));
    }

    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true)->orderBy('featured_order');
    }
}
