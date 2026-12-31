<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogueRequest;
use App\Models\Category;
use App\Models\Promotion;
use App\Models\Vendor;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function index(CatalogueRequest $request): View
    {
        $filters = $request->validated();

        $query = Promotion::visible()
            ->with(['vendor', 'category']);

        // Header search: promotion title or shop name.
        if ($request->filled('q')) {
            $query->where(function ($search) use ($filters) {
                $search->where('title', 'like', '%'.$filters['q'].'%')
                    ->orWhereHas('vendor', function ($vendor) use ($filters) {
                        $vendor->where('shop_name', 'like', '%'.$filters['q'].'%');
                    });
            });
        }

        // Filter by category slug.
        if ($request->filled('category')) {
            $query->whereHas('category', function ($category) use ($filters) {
                $category->where('slug', $filters['category']);
            });
        }

        // Filter by vendor slug.
        if ($request->filled('vendor')) {
            $query->whereHas('vendor', function ($vendor) use ($filters) {
                $vendor->where('slug', $filters['vendor']);
            });
        }

        // Filter by minimum discount.
        if ($request->filled('min_discount')) {
            $query->where('discount_percent', '>=', $filters['min_discount']);
        }

        // Filter by minimum sale price.
        if ($request->filled('min_price')) {
            $query->where('sale_price', '>=', $filters['min_price']);
        }

        // Filter by maximum sale price.
        if ($request->filled('max_price')) {
            $query->where('sale_price', '<=', $filters['max_price']);
        }

        // Sort promotions.
        match ($filters['sort'] ?? 'newest') {
            'discount' => $query->orderByDesc('discount_percent'),
            'ending' => $query->orderBy('end_date'),
            'price' => $query->orderBy('sale_price'),
            'newest' => $query->latest(),
        };

        // Paginate and preserve filters.
        $promotions = $query
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        // Retrieve available categories.
        $categories = Category::active()
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get();

        // Retrieve approved vendors.
        $vendors = Vendor::approved()
            ->orderBy('shop_name')
            ->get();

        return view('catalogue.index', compact(
            'promotions',
            'categories',
            'vendors',
            'filters'
        ));
    }
}
