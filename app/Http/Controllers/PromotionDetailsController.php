<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Illuminate\View\View;

class PromotionDetailsController extends Controller
{
    public function show(Promotion $promotion): View
    {
        // Expired, sold out, blocked, etc. get a 404.
        abort_unless(Promotion::visible()->whereKey($promotion->id)->exists(), 404);

        $promotion->load(['vendor', 'category']);

        return view('promotions.show', compact('promotion'));
    }
}