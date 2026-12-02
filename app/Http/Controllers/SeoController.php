<?php

namespace App\Http\Controllers;

use App\Support\Blog;
use Illuminate\Http\Response;

/** robots.txt and sitemap.xml, built from APP_URL so they are right on any domain. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /auth',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function sitemap(): Response
    {
        $posts = Blog::posts();
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('order'), 'priority' => '0.9'],
            ['loc' => route('track'), 'priority' => '0.5'],
            ['loc' => route('blog'), 'priority' => '0.6', 'lastmod' => $posts->first()['date'] ?? null],
            ...$posts->map(fn ($p) => ['loc' => route('blog.show', $p['slug']), 'priority' => '0.6', 'lastmod' => $p['date']])->all(),
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'
                .(! empty($u['lastmod']) ? '<lastmod>'.$u['lastmod']->toDateString().'</lastmod>' : '')
                .'<priority>'.$u['priority'].'</priority></url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
