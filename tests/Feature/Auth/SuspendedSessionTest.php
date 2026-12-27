<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-08 follow-up: suspending a logged-in user ends their session
class SuspendedSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_suspended_while_logged_in_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create(['role' => 'client', 'status' => 'active']);

        $this->actingAs($user);

        $user->update(['status' => 'suspended']);

        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_active_user_keeps_their_session(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['role' => 'client', 'status' => 'active']);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk();

        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_can_still_open_public_pages(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk();
    }
}
