<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Promotion;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featured = Promotion::visible()
            ->featured()
            ->with(['vendor', 'category'])
            ->take(8)
            ->get();

        $regular = Promotion::visible()
            ->where('is_featured', false)
            ->with(['vendor', 'category'])
            ->latest()
            ->orderByDesc('id')
            ->take(8 - $featured->count())
            ->get();

        $promotions = $featured->concat($regular);

        $categories = Category::active()
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get();

        return view('welcome', compact('promotions', 'categories'));
    }
}
