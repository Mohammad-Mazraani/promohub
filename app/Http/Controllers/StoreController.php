<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use Illuminate\View\View;

// US-18: a vendor's public store page
class StoreController extends Controller
{
    public function show(Vendor $vendor): View
    {
        // Pending, rejected and suspended shops have no public page.
        abort_unless($vendor->isApproved(), 404);

        $promotions = $vendor->promotions()
            ->visible()
            ->with(['vendor', 'category'])
            ->orderByDesc('is_featured')
            ->latest()
            ->orderByDesc('id')
            ->paginate(12);

        return view('stores.show', compact('vendor', 'promotions'));
    }
}
