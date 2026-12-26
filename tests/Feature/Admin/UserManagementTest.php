<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-08 Admin suspends and reactivates users
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $status = 'active', string $name = 'Test User'): User
    {
        return User::factory()->create(compact('role', 'status', 'name'));
    }

    public function test_list_filters_by_role_and_status(): void
    {
        $this->user('client', 'suspended', 'Sami Suspended');
        $this->user('client', 'active', 'Alia Active');
        $this->user('vendor', 'suspended', 'Victor Vendor');

        $this->actingAs($this->user('admin'))
            ->get(route('admin.users.index', ['role' => 'client', 'status' => 'suspended']))
            ->assertOk()
            ->assertSee('Sami Suspended')
            ->assertDontSee('Alia Active')
            ->assertDontSee('Victor Vendor');
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $user = $this->user('client', 'suspended');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_reactivating_restores_access(): void
    {
        $user = $this->user('client', 'suspended');

        $this->actingAs($this->user('admin'))->patch(route('admin.users.reactivate', $user));
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_cannot_suspend_themselves(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $admin))
            ->assertSessionHas('error');

        $this->assertSame('active', $admin->refresh()->status->value);
    }

    public function test_non_admin_cannot_suspend_users(): void
    {
        $target = $this->user('client');

        $this->actingAs($this->user('client'))
            ->patch(route('admin.users.suspend', $target))
            ->assertForbidden();
    }
}
