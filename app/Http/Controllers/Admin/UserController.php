<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// US-08: the admin suspends and reactivates users
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::query()
            ->when(in_array($role, UserRole::values(), true), fn ($query) => $query->where('role', $role))
            ->when(in_array($status, UserStatus::values(), true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'role', 'status'));
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', __('You cannot suspend your own account.'));
        }

        $user->update(['status' => UserStatus::Suspended]);

        return back()->with('success', __(':name was suspended.', ['name' => $user->name]));
    }

    public function reactivate(User $user): RedirectResponse
    {
        $user->update(['status' => UserStatus::Active]);

        return back()->with('success', __(':name was reactivated.', ['name' => $user->name]));
    }
}
