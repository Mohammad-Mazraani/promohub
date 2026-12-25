<?php

namespace Tests\Feature\Admin;

use App\Enums\VendorStatus;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-07 Admin approves or rejects new shops
class VendorApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function vendor(string $status = 'pending', string $shop = 'Test Shop'): Vendor
    {
        $user = User::factory()->create(['role' => 'vendor']);

        return Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $shop,
            'slug' => str($shop)->slug().'-'.$user->id,
            'status' => $status,
        ]);
    }

    public function test_admin_sees_pending_vendors_by_default(): void
    {
        $pending = $this->vendor('pending', 'Zaatar House');
        $approved = $this->vendor('approved', 'TechZone');

        $this->actingAs($this->admin())
            ->get(route('admin.vendors.index'))
            ->assertOk()
            ->assertSee('Zaatar House')
            ->assertDontSee('TechZone');
    }

    public function test_admin_can_approve_a_pending_vendor(): void
    {
        $admin = $this->admin();
        $vendor = $this->vendor();

        $this->actingAs($admin)
            ->patch(route('admin.vendors.approve', $vendor))
            ->assertRedirect()
            ->assertSessionHas('success');

        $vendor->refresh();
        $this->assertSame(VendorStatus::Approved, $vendor->status);
        $this->assertSame($admin->id, $vendor->approved_by);
        $this->assertNotNull($vendor->approved_at);
    }

    public function test_rejecting_needs_a_reason(): void
    {
        $vendor = $this->vendor();

        $this->actingAs($this->admin())
            ->patch(route('admin.vendors.reject', $vendor), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason', null, 'reject');

        $this->assertSame(VendorStatus::Pending, $vendor->refresh()->status);
    }

    public function test_admin_can_reject_with_a_reason_and_the_vendor_sees_it(): void
    {
        $vendor = $this->vendor();

        $this->actingAs($this->admin())
            ->patch(route('admin.vendors.reject', $vendor), ['rejection_reason' => 'Missing business details'])
            ->assertSessionHas('success');

        $vendor->refresh();
        $this->assertSame(VendorStatus::Rejected, $vendor->status);
        $this->assertSame('Missing business details', $vendor->rejection_reason);

        $this->actingAs($vendor->user)
            ->get(route('vendor.dashboard'))
            ->assertSee('Missing business details');
    }

    public function test_only_approved_vendors_can_be_suspended(): void
    {
        $pending = $this->vendor('pending');
        $approved = $this->vendor('approved', 'Cedar Sports');
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.vendors.suspend', $pending))->assertSessionHas('error');
        $this->assertSame(VendorStatus::Pending, $pending->refresh()->status);

        $this->actingAs($admin)->patch(route('admin.vendors.suspend', $approved))->assertSessionHas('success');
        $this->assertSame(VendorStatus::Suspended, $approved->refresh()->status);
    }

    public function test_non_admins_cannot_open_or_use_vendor_approvals(): void
    {
        $vendor = $this->vendor();
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->get(route('admin.vendors.index'))->assertForbidden();
        $this->actingAs($vendor->user)->patch(route('admin.vendors.approve', $vendor))->assertForbidden();
        $this->assertSame(VendorStatus::Pending, $vendor->refresh()->status);
    }
}
