<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StorePromotionRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PromotionController extends Controller
{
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
            ->route('vendor.promotions.create')
            ->with('success', __('Promotion created successfully.'));
    }
}
