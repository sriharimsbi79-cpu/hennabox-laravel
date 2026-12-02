<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_shows_catalog(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Fresh henna,', false)
            ->assertSee('Natural Brown')
            ->assertSee('₹349')
            ->assertSee('Siva Saloon Shop')
            ->assertSee('wa.me/917993875280', false);
    }

    public function test_later_pages_show_coming_soon(): void
    {
        foreach (['/order', '/track', '/auth', '/blog'] as $path) {
            $this->get($path)->assertOk()->assertSee('Coming soon');
        }
    }
}
