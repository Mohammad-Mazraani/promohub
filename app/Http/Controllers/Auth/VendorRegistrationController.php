<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\VendorRegistrationRequest;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VendorRegistrationController extends Controller
{
    public function create()
    {
        return view('auth.vendor-register');
    }

    public function store(VendorRegistrationRequest $request)
    {
        // Both rows are saved together, or neither is
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password, // hashed by the model
                'role' => 'vendor',               // set here, never from the form
                'phone' => $request->phone,
            ]);

            $slug = Str::slug($request->shop_name);
            if (Vendor::where('slug', $slug)->exists()) {
                $slug .= '-' . Str::lower(Str::random(5));
            }

            Vendor::create([
                'user_id' => $user->id,
                'shop_name' => $request->shop_name,
                'slug' => $slug,
                'phone' => $request->phone,
                'address' => $request->address,
                'city' => $request->city,
                'business_email' => $request->business_email,
                'description' => $request->description,
                'status' => 'pending',
            ]);

            return $user;
        });

        event(new Registered($user)); // sends the verification email
        Auth::login($user);

        return redirect()->route('dashboard');
    }
}
