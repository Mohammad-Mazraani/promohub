<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\UpdateShopProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ShopProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $vendor = $request->user()->vendor()->firstOrFail();

        return view('vendor.shop', [
            'vendor' => $vendor,
        ]);
    }

    public function update(UpdateShopProfileRequest $request): RedirectResponse
    {
        $vendor = $request->user()->vendor()->firstOrFail();
        $validated = $request->validated();

        $oldLogoPath = $vendor->logo_path;
        $logoPath = $oldLogoPath;

        if ($request->boolean('remove_logo')) {
            $logoPath = null;
        }

        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('vendors/logos', 'public');
        }

        $vendor->update([
            'shop_name'   => $validated['shop_name'],
            'phone'       => $validated['phone'] ?? null,
            'address'     => $validated['address'] ?? null,
            'city'        => $validated['city'] ?? null,
            'business_email' => $validated['business_email'] ?? null,
            'description' => $validated['description'] ?? null,
            'logo_path'   => $logoPath,
        ]);

        if ($oldLogoPath && $oldLogoPath !== $logoPath) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return redirect()
            ->route('vendor.shop.edit')
            ->with('success', __('Store profile updated successfully.'));
    }
}