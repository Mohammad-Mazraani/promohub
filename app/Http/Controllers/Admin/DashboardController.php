<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', ['report' => $this->salesReport()]);
    }

    // US-29: this month's sales of all shops, delivered orders only (same rule as the vendor report)
    private function salesReport(): array
    {
        $sold = fn () => OrderItem::query()->deliveredThisMonth();

        return [
            'revenue' => (float) $sold()->sum('line_total'),
            'orders' => $sold()->distinct()->count('order_id'),
            'items' => (int) $sold()->sum('quantity'),
            'bestVendors' => $sold()
                ->selectRaw('vendor_id, COUNT(DISTINCT order_id) as orders_count, SUM(quantity) as sold, SUM(line_total) as revenue')
                ->with('vendor')
                ->groupBy('vendor_id')
                ->orderByDesc('revenue')
                ->orderBy('vendor_id')
                ->limit(5)
                ->get(),
            'topPromotions' => $sold()
                ->selectRaw('promotion_id, MAX(vendor_id) as vendor_id, MAX(title) as title, SUM(quantity) as sold, SUM(line_total) as revenue')
                ->with('vendor')
                ->groupBy('promotion_id')
                ->orderByDesc('revenue')
                ->orderBy('promotion_id')
                ->limit(5)
                ->get(),
        ];
    }
}
