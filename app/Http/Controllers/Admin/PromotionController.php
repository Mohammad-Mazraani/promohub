<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PromotionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateFeaturedOrderRequest;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// US-19: the admin blocks or features any promotion
class PromotionController extends Controller
{
    private const TABS = ['all', 'active', 'featured', 'blocked'];

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'all';
        $search = trim((string) $request->query('q', ''));

        $base = Promotion::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhereHas('vendor', fn (Builder $q) => $q->where('shop_name', 'like', "%{$search}%"));
                });
            });

        $filters = [
            'all' => fn (Builder $q) => $q,
            'active' => fn (Builder $q) => $q->where('status', PromotionStatus::Active),
            'featured' => fn (Builder $q) => $q->where('is_featured', true),
            'blocked' => fn (Builder $q) => $q->where('status', PromotionStatus::Blocked),
        ];

        $counts = [];
        foreach ($filters as $key => $filter) {
            $counts[$key] = $filter(clone $base)->count();
        }

        $promotions = $filters[$tab](clone $base)
            ->with(['vendor', 'category'])
            ->when($tab === 'featured',
                fn (Builder $q) => $q->orderBy('featured_order'),
                fn (Builder $q) => $q->latest()->orderByDesc('id'))
            ->paginate(15)
            ->withQueryString();

        return view('admin.promotions.index', compact('promotions', 'tab', 'search', 'counts'));
    }

    public function block(Promotion $promotion): RedirectResponse
    {
        // A blocked promotion leaves the site and the home page.
        $promotion->update([
            'status' => PromotionStatus::Blocked,
            'is_featured' => false,
            'featured_order' => null,
        ]);

        return back()->with('success', __('":title" was blocked.', ['title' => $promotion->title]));
    }

    public function unblock(Promotion $promotion): RedirectResponse
    {
        if ($promotion->status !== PromotionStatus::Blocked) {
            return back();
        }

        // Back to Inactive: the vendor decides when to publish it again.
        $promotion->update(['status' => PromotionStatus::Inactive]);

        return back()->with('success', __('":title" was unblocked. The vendor can publish it again.', ['title' => $promotion->title]));
    }

    public function feature(Promotion $promotion): RedirectResponse
    {
        if ($promotion->status === PromotionStatus::Blocked) {
            return back()->with('error', __('A blocked promotion cannot be featured.'));
        }

        if (! $promotion->is_featured) {
            $promotion->update([
                'is_featured' => true,
                'featured_order' => (int) Promotion::where('is_featured', true)->max('featured_order') + 1,
            ]);
        }

        return back()->with('success', __('":title" is now featured on the home page.', ['title' => $promotion->title]));
    }

    public function unfeature(Promotion $promotion): RedirectResponse
    {
        $promotion->update(['is_featured' => false, 'featured_order' => null]);

        return back()->with('success', __('":title" was removed from the home page.', ['title' => $promotion->title]));
    }

    public function order(UpdateFeaturedOrderRequest $request, Promotion $promotion): RedirectResponse
    {
        if (! $promotion->is_featured) {
            return back()->with('error', __('Only featured promotions have a home page order.'));
        }

        $promotion->update(['featured_order' => $request->integer('featured_order')]);

        return back()->with('success', __('Home page order saved.'));
    }
}
