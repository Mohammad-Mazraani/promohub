<?php

namespace App\Http\Controllers\Admin;
use App\Notifications\VendorStatusChanged;

use App\Enums\VendorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectVendorRequest;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// US-07: the admin approves, rejects, suspends and reactivates vendors
class VendorController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        if (! in_array($status, VendorStatus::values(), true)) {
            $status = VendorStatus::Pending->value;
        }

        // Number of vendors per status, for the tab counts: ['pending' => 4, 'approved' => 38, ...]
        $counts = DB::table('vendors')->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $vendors = Vendor::with('user')
            ->where('status', $status)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.vendors.index', compact('vendors', 'status', 'counts'));
    }

    // Pending, rejected or suspended → approved
    public function approve(Request $request, Vendor $vendor): RedirectResponse
    {
        if ($vendor->status === VendorStatus::Approved) {
            return back()->with('error', __(':shop is already approved.', ['shop' => $vendor->shop_name]));
        }

        $vendor->update([
            'status' => VendorStatus::Approved,
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
            'rejection_reason' => null,
        ]);
        $vendor->user->notify((new VendorStatusChanged($vendor))->locale($vendor->user->locale));

        return back()->with('success', __(':shop was approved and can now sell.', ['shop' => $vendor->shop_name]));
    }

    // Pending → rejected, with a reason the vendor sees
    public function reject(RejectVendorRequest $request, Vendor $vendor): RedirectResponse
    {
        if ($vendor->status !== VendorStatus::Pending) {
            return back()->with('error', __('Only pending vendors can be rejected.'));
        }

        $vendor->update([
            'status' => VendorStatus::Rejected,
            'approved_at' => null,
            'approved_by' => $request->user()->id, // the admin who decided
            'rejection_reason' => $request->validated('rejection_reason'),
        ]);
        $vendor->user->notify((new VendorStatusChanged($vendor))->locale($vendor->user->locale));

        return back()->with('success', __(':shop was rejected.', ['shop' => $vendor->shop_name]));
    }

    // Approved → suspended (stops selling; reactivate with approve)
    public function suspend(Vendor $vendor): RedirectResponse
    {
        if ($vendor->status !== VendorStatus::Approved) {
            return back()->with('error', __('Only approved vendors can be suspended.'));
        }

        $vendor->update(['status' => VendorStatus::Suspended]);

        return back()->with('success', __(':shop was suspended.', ['shop' => $vendor->shop_name]));
    }
}
