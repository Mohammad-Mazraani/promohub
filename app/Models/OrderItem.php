<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'promotion_id',
        'vendor_id',
        'title',
        'unit_original_price',
        'discount_percent',
        'unit_price',
        'quantity',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_original_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'discount_percent' => 'integer',
            'quantity' => 'integer',
        ];
    }

    // Items that count as revenue this month: delivered orders only, by delivery date.
    // Revenue = OrderItem::deliveredThisMonth()->sum('line_total'), so it never includes the delivery fee.
    public function scopeDeliveredThisMonth(Builder $query): void
    {
        $query->whereHas('order.delivery', fn (Builder $delivery) => $delivery
            ->where('status', DeliveryStatus::Delivered)
            ->whereBetween('delivered_at', [now()->startOfMonth(), now()->endOfMonth()]));
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // withTrashed: the promotion may be soft-deleted after the sale
    public function promotion()
    {
        return $this->belongsTo(Promotion::class)->withTrashed();
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}
