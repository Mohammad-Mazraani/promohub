<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-10 Admin creates Delivery Manager accounts
class DeliveryManagerTest extends TestCase
{
    use RefreshDatabase;

    private array $data = [
        'name' => 'New Manager',
        'email' => 'manager@example.com',
        'password' => 'Str0ng-Pass!23',
        'password_confirmation' => 'Str0ng-Pass!23',
    ];

    public function test_admin_creates_a_delivery_manager_who_can_log_in(): void
    {   /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.users.delivery-managers.store'), $this->data)
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['email' => 'manager@example.com', 'role' => 'delivery']);

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'manager@example.com', 'password' => 'Str0ng-Pass!23']);

        $this->assertAuthenticated();
        $this->get(route('delivery.dashboard'))->assertOk();
    }

    public function test_public_sign_up_cannot_create_a_delivery_account(): void
    {
        $this->post(route('register'), $this->data + ['role' => 'delivery']);

        $this->assertDatabaseHas('users', ['email' => 'manager@example.com']);
        $this->assertDatabaseMissing('users', ['role' => 'delivery']);
    }

    public function test_non_admin_cannot_create_a_delivery_manager(): void
    {   /** @var User $client */
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('admin.users.delivery-managers.store'), $this->data)
            ->assertForbidden();
    }
}
