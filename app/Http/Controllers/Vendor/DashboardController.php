<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $shop = $request->user()->vendor;

        // Only approved shops sell, so only they get a report
        $report = $shop?->isApproved() ? $this->salesReport($shop) : null;

        return view('vendor.dashboard', compact('shop', 'report'));
    }

    // US-29: this month's sales, delivered orders only (same revenue as the vendor orders page)
    private function salesReport(Vendor $shop): array
    {
        $sold = fn () => $shop->orderItems()->deliveredThisMonth();

        return [
            'revenue' => (float) $sold()->sum('line_total'),
            'orders' => $sold()->distinct()->count('order_id'),
            'items' => (int) $sold()->sum('quantity'),
            'topPromotions' => $sold()
                ->selectRaw('promotion_id, MAX(title) as title, SUM(quantity) as sold, SUM(line_total) as revenue')
                ->groupBy('promotion_id')
                ->orderByDesc('revenue')
                ->orderBy('promotion_id')
                ->limit(5)
                ->get(),
        ];
    }
}
