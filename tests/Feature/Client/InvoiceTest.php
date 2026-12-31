<?php

namespace Tests\Feature\Client;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// US-23: View and print customer invoices
class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function client(): User
    {
        /** @var User $user */
        $user = User::factory()->create(['role' => 'client']);

        return $user;
    }

    private function promotion(
        string $shopName,
        array $changes = []
    ): Promotion {
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $vendor = Vendor::create([
            'user_id' => $vendorUser->id,
            'shop_name' => $shopName,
            'slug' => 'shop-'.$vendorUser->id,
            'status' => 'approved',
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'electronics'],
            [
                'name_en' => 'Electronics',
                'name_ar' => 'Electronics',
                'name_fr' => 'Electronics',
            ],
        );

        return Promotion::create(array_merge([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'title' => 'Test Deal',
            'slug' => 'deal-'.$vendor->id,
            'description' => 'A test deal',
            'original_price' => 100,
            'discount_percent' => 20,
            'stock_quantity' => 10,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'status' => 'active',
        ], $changes));
    }

    private function createInvoice(User $client): Invoice
    {
        Setting::setValue('delivery_fee', '5.00');

        $first = $this->promotion('Test Electronics', [
            'title' => 'Wireless Earbuds',
            'original_price' => 80,
            'discount_percent' => 25,
        ]);

        $second = $this->promotion('Test Fashion', [
            'title' => 'Winter Jacket',
            'original_price' => 120,
            'discount_percent' => 40,
        ]);

        $client->cartItems()->create([
            'promotion_id' => $first->id,
            'quantity' => 2,
        ]);

        $client->cartItems()->create([
            'promotion_id' => $second->id,
            'quantity' => 1,
        ]);

        $this->actingAs($client)
            ->post(route('checkout.store'), [
                'shipping_name' => 'Test Client',
                'shipping_phone' => '70123456',
                'shipping_city' => 'Beirut',
                'shipping_address' => 'Main Street 1',
            ])
            ->assertSessionHas('success');

        return Invoice::whereHas('order', function ($query) use ($client) {
            $query->where('client_id', $client->id);
        })->sole();
    }

    public function test_customer_can_view_own_invoice(): void
    {
        $this->withoutVite();

        $client = $this->client();
        $invoice = $this->createInvoice($client);

        $this->actingAs($client)
            ->get(route('client.invoices.show', $invoice))
            ->assertOk()
            ->assertViewIs('client.invoices.show')
            ->assertSee($invoice->invoice_number)
            ->assertSee($invoice->order->order_number)
            ->assertSee('Test Client')
            ->assertSee('Cash on delivery')
            ->assertSee('Unpaid')
            ->assertSee('Print invoice')
            ->assertSee('window.print()', false);
    }

    public function test_customer_cannot_view_another_customers_invoice(): void
    {
        $owner = $this->client();
        $invoice = $this->createInvoice($owner);

        $anotherClient = $this->client();

        $this->actingAs($anotherClient)
            ->get(route('client.invoices.show', $invoice))
            ->assertForbidden()
            ->assertDontSee($invoice->invoice_number);
    }

    public function test_guest_cannot_view_invoice(): void
    {
        $client = $this->client();
        $invoice = $this->createInvoice($client);

        $this->post(route('logout'));

        $this->get(route('client.invoices.show', $invoice))
            ->assertRedirect(route('login'));
    }

    public function test_other_roles_cannot_view_customer_invoice(): void
    {
        $client = $this->client();
        $invoice = $this->createInvoice($client);

        foreach (['vendor', 'delivery'] as $role) {
            /** @var User $user */
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('client.invoices.show', $invoice))
                ->assertForbidden();
        }
    }

    public function test_admin_can_view_any_invoice(): void
    {
        $this->withoutVite();

        $invoice = $this->createInvoice($this->client());

        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('client.invoices.show', $invoice))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee(route('admin.orders.index'), false);
    }

    public function test_order_page_links_to_the_invoice(): void
    {
        $this->withoutVite();

        $client = $this->client();
        $invoice = $this->createInvoice($client);

        $this->actingAs($client)
            ->get(route('client.orders.index', ['order' => $invoice->order_id]))
            ->assertOk()
            ->assertSee(route('client.invoices.show', $invoice), false);
    }

    public function test_nonexistent_invoice_returns_not_found(): void
    {
        $this->actingAs($this->client())
            ->get(route('client.invoices.show', 999999))
            ->assertNotFound();
    }

    public function test_invoice_groups_items_by_vendor(): void
    {
        $this->withoutVite();

        $client = $this->client();
        $invoice = $this->createInvoice($client);

        $response = $this->actingAs($client)
            ->get(route('client.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Test Electronics')
            ->assertSee('Test Fashion')
            ->assertSee('Wireless Earbuds')
            ->assertSee('Winter Jacket');

        $groups = $response->viewData('vendorBreakdown');

        $this->assertCount(2, $groups);

        $electronics = $groups->first(
            fn ($group) => $group['vendor']->shop_name === 'Test Electronics'
        );

        $fashion = $groups->first(
            fn ($group) => $group['vendor']->shop_name === 'Test Fashion'
        );

        $this->assertNotNull($electronics);
        $this->assertNotNull($fashion);

        $this->assertCount(1, $electronics['items']);
        $this->assertCount(1, $fashion['items']);

        $this->assertSame(
            'Wireless Earbuds',
            $electronics['items']->first()->title
        );

        $this->assertSame(
            'Winter Jacket',
            $fashion['items']->first()->title
        );

        $this->assertEquals(120, $electronics['subtotal']);
        $this->assertEquals(72, $fashion['subtotal']);
    }

    public function test_invoice_displays_correct_financial_totals(): void
    {
        $this->withoutVite();

        $client = $this->client();
        $invoice = $this->createInvoice($client);

        $this->assertEquals(192, $invoice->subtotal);
        $this->assertEquals(5, $invoice->delivery_fee);
        $this->assertEquals(0, $invoice->tax_amount);
        $this->assertEquals(197, $invoice->total);

        $this->actingAs($client)
            ->get(route('client.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('$80.00')
            ->assertSee('25%')
            ->assertSee('$60.00')
            ->assertSee('$120.00')
            ->assertSee('40%')
            ->assertSee('$72.00')
            ->assertSee('$192.00')
            ->assertSee('$5.00')
            ->assertSee('$0.00')
            ->assertSee('$197.00');
    }

    public function test_invoice_keeps_original_purchase_prices(): void
    {
        $this->withoutVite();

        $client = $this->client();
        $invoice = $this->createInvoice($client);

        $item = $invoice->order->items()
            ->where('title', 'Wireless Earbuds')
            ->firstOrFail();

        // Change the promotion after the purchase.
        $item->promotion->update([
            'original_price' => 200,
            'discount_percent' => 50,
        ]);

        // Change the current delivery fee as well.
        Setting::setValue('delivery_fee', '10.00');

        $this->actingAs($client)
            ->get(route('client.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('$80.00')
            ->assertSee('25%')
            ->assertSee('$60.00')
            ->assertSee('$5.00')
            ->assertSee('$197.00')
            ->assertDontSee('$200.00')
            ->assertDontSee('$100.00')
            ->assertDontSee('$10.00');

        $this->assertEquals(197, $invoice->refresh()->total);
    }
}
