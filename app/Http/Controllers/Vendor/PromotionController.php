<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StorePromotionRequest;
use App\Models\Category;
use App\Http\Requests\Vendor\UpdatePromotionRequest;
use App\Models\Promotion;
use App\Enums\PromotionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PromotionController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->user()->vendor;

        abort_unless($vendor, 403);

        $tab = $request->query('status', 'all');

        if (! in_array($tab, ['all', 'active', 'scheduled', 'expired'], true)) {
            $tab = 'all';
        }

        $now = now();

        $base = $vendor->promotions()->getQuery();

        $published = (clone $base)
            ->where('status', PromotionStatus::Active)
            ->where('end_date', '>', $now)
            ->where('stock_quantity', '>', 0);

        $queries = [
            'all' => clone $base,

            'active' => (clone $published)
                ->where('start_date', '<=', $now),

            'scheduled' => (clone $published)
                ->where('start_date', '>', $now),

            'expired' => (clone $base)
                ->whereIn('status', [
                    PromotionStatus::Active,
                    PromotionStatus::Inactive,
                    PromotionStatus::Expired,
                ])
                ->where(function (Builder $query) use ($now) {
                    $query->where('status', PromotionStatus::Expired)
                        ->orWhere('end_date', '<=', $now)
                        ->orWhere('stock_quantity', 0);
                }),
        ];

        $counts = [];

        foreach ($queries as $key => $query) {
            $counts[$key] = (clone $query)->count();
        }

        $promotions = $queries[$tab]
            ->with('category')
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('vendor.promotions.index', compact(
            'vendor', 'promotions', 'tab', 'counts', 'now'
        ));
    }

    public function create(Request $request): View
    {
        abort_unless(
            $request->user()->vendor?->isApproved(), 403
        );

        $categories = Category::active()
            ->orderBy('sort_order')
            ->get();

        return view('vendor.promotions.create', compact('categories'));
    }

    public function store(StorePromotionRequest $request): RedirectResponse
    {
        $vendor = $request->user()->vendor;

        $data = $request->validated();

        unset($data['image']);

        $slug = Str::slug($data['title']) ?: 'promotion';

        $data['slug'] = Str::limit($slug, 130, '')
            . '-' . Str::uuid();

        $data['start_date'] .= ' 00:00:00';
        $data['end_date'] .= ' 23:59:59';

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')
                ->store('promotions', 'public');

            if ($imagePath === false) {
                return back()->withInput()->withErrors([
                    'image' => __('The image could not be uploaded.'),
                ]);
            }

            $data['image_path'] = $imagePath;
        }

        try {
            $vendor->promotions()->create($data);
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()
            ->route('vendor.promotions.index')
            ->with('success', __('Promotion created successfully.'));
    }

    public function edit(Request $request, Promotion $promotion): View
    {
        $vendor = $request->user()->vendor;

        abort_unless(
            $vendor?->isApproved()
            && (int) $promotion->vendor_id === (int) $vendor->id
            && $promotion->status !== PromotionStatus::Blocked,
            403
        );

        $categories = Category::active()
            ->orderBy('sort_order')
            ->get();

        return view('vendor.promotions.edit', compact(
            'promotion', 'categories'
        ));
    }

    public function update(UpdatePromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $data = $request->validated();

        unset($data['image']);

        $data['start_date'] .= ' 00:00:00';
        $data['end_date'] .= ' 23:59:59';

        $oldImagePath = $promotion->image_path;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')
                ->store('promotions', 'public');

            if ($newImagePath === false) {
                return back()->withInput()->withErrors([
                    'image' => __('The image could not be uploaded.'),
                ]);
            }

            $data['image_path'] = $newImagePath;
        }

        try {
            $promotion->update($data);
        } catch (Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($newImagePath && $oldImagePath
            && str_starts_with($oldImagePath, 'promotions/')
            && ! Promotion::withTrashed()
                ->where('image_path', $oldImagePath)
                ->exists()) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('vendor.promotions.index')
            ->with('success', __('Promotion updated successfully.'));
    }

    public function destroy(Request $request, Promotion $promotion): RedirectResponse
    {
        $vendor = $request->user()->vendor;

        abort_unless(
            $vendor?->isApproved()
            && (int) $promotion->vendor_id === (int) $vendor->id,
            403
        );

        $promotion->delete();

        return redirect()
            ->route('vendor.promotions.index')
            ->with('success', __('Promotion deleted successfully.'));
    }
}
