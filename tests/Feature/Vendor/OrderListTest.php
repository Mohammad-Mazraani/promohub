<?php

namespace Tests\Feature\Vendor;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('vendor.orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_a_client_cannot_open_the_vendor_orders_page(): void
    {
        /** @var User $client */
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)
            ->get(route('vendor.orders.index'))
            ->assertForbidden();
    }
}
