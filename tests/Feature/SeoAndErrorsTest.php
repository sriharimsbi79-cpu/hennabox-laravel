<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class SeoAndErrorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_and_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSee("Disallow: /admin\nDisallow: /account", false)
            ->assertSee('Sitemap: http://localhost/sitemap.xml', false);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        foreach (['http://localhost', 'http://localhost/order', 'http://localhost/track', 'http://localhost/blog'] as $url) {
            $this->assertStringContainsString("<loc>{$url}</loc>", $xml);
        }
        $this->assertStringNotContainsString('/admin', $xml);
    }

    public function test_home_page_has_share_preview_and_store_data(): void
    {
        $html = $this->get('/')->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost">', false)
            ->assertSee('<meta property="og:image" content="http://localhost/images/og-image.jpg">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->getContent();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $data = json_decode($m[1] ?? '', true);
        $this->assertSame('Organization', $data['@graph'][0]['@type']);
        $this->assertSame('+917993875280', $data['@graph'][0]['contactPoint']['telephone']);
        $stores = array_values(array_filter($data['@graph'], fn ($n) => $n['@type'] === 'Store'));
        $this->assertCount(3, $stores);
        $this->assertSame('Mo-Su 06:00-21:00', $stores[0]['openingHours']);
        $this->assertSame('522616', $stores[0]['address']['postalCode']);
    }

    public function test_private_pages_are_not_indexed(): void
    {
        $this->get('/auth')->assertSee('<meta name="robots" content="noindex, nofollow">', false)->assertDontSee('rel="canonical"', false);
        $this->get('/admin/login')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_branded_error_pages(): void
    {
        config(['app.debug' => false]);
        Route::get('/_test-boom', fn () => throw new RuntimeException('boom'));

        $this->get('/no-such-page')->assertNotFound()
            ->assertSee('Page not found')->assertSee('Henna Box')->assertSee('wa.me/917993875280', false);

        $this->get('/_test-boom')->assertStatus(500)
            ->assertSee('This page didn’t load')->assertSee('Try again')->assertDontSee('boom');

        foreach ([403 => 'You can’t open this page', 419 => 'This page expired', 429 => 'Too many tries', 503 => 'Back soon'] as $code => $text) {
            $this->assertStringContainsString($text, view("errors.{$code}")->render());
        }
    }
}
