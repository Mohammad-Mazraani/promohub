<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_page_is_public_and_shows_the_current_delivery_fee(): void
    {
        $this->withoutVite();
        Setting::setValue('delivery_fee', '7.50');

        $this->get(route('help'))
            ->assertOk()
            ->assertSee('$7.50')
            ->assertSee('id="delivery"', false)
            ->assertSee('id="contact"', false);
    }

    public function test_footer_links_to_the_help_page(): void
    {
        $this->withoutVite();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('help').'#delivery', false)
            ->assertSee(route('help').'#contact', false);
    }
}
