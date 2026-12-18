<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Invoice extends Model
{
    protected $fillable = [
        'order_id',
        'invoice_number',
        'issued_at',
        'subtotal',
        'delivery_fee',
        'tax_amount',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Per-vendor breakdown (INV-01): the order's items grouped by vendor.
     * Returns a collection keyed by vendor_id: ['vendor' => Vendor, 'items' => [...], 'subtotal' => 12.50]
     */
    public function vendorBreakdown(): Collection
    {
        return $this->order->items()->with('vendor')->get()
            ->groupBy('vendor_id')
            ->map(fn (Collection $items) => [
                'vendor' => $items->first()->vendor,
                'items' => $items,
                'subtotal' => round($items->sum(fn ($item) => (float) $item->line_total), 2),
            ]);
    }
}
