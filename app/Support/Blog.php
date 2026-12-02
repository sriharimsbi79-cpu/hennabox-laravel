<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Messy Look", the Henna Box blog.
 *
 * Each post is a Markdown file in resources/blog (see resources/blog/README.md).
 * No database and no admin page: add a file, push to GitHub, deploy.
 * The file name is the web address: resources/blog/oiling-before-henna.md
 * becomes /blog/oiling-before-henna.
 */
class Blog
{
    /** @return Collection<int, array{slug: string, title: string, date: CarbonImmutable, description: string, html: string}> */
    public static function posts(): Collection
    {
        $dir = config('hennabox.blog_path', resource_path('blog'));
        $files = is_dir($dir) ? glob($dir.'/*.md') : [];

        return collect($files)
            ->reject(fn (string $f) => strtolower(basename($f)) === 'readme.md')
            ->map(fn (string $f) => self::read($f))
            ->filter()
            ->sortByDesc(fn (array $p) => $p['date']->timestamp)
            ->values();
    }

    public static function find(string $slug): ?array
    {
        return self::posts()->firstWhere('slug', $slug);
    }

    /** One post, or null when it is a draft, dated in the future or unreadable. */
    private static function read(string $file): ?array
    {
        $slug = basename($file, '.md');
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return null;
        }

        $raw = str_replace("\r\n", "\n", (string) file_get_contents($file));
        $meta = [];
        if (preg_match('/^---\n(.*?)\n---\n(.*)$/s', $raw, $m)) {
            foreach (explode("\n", $m[1]) as $line) {
                if (str_contains($line, ':')) {
                    [$k, $v] = explode(':', $line, 2);
                    $meta[strtolower(trim($k))] = trim(trim($v), "\"'");
                }
            }
            $raw = $m[2];
        }

        if (in_array(strtolower($meta['draft'] ?? ''), ['true', 'yes', '1'], true)) {
            return null;
        }

        try {
            $date = CarbonImmutable::parse($meta['date'] ?? '@'.filemtime($file), config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
        if ($date->isFuture()) {
            return null;
        }

        // Customer-facing HTML: raw HTML in the file is removed, unsafe links are dropped.
        $html = Str::markdown($raw, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return [
            'slug' => $slug,
            'title' => $meta['title'] ?? Str::headline($slug),
            'date' => $date,
            'description' => $meta['description'] ?? Str::limit(trim(strip_tags($html)), 155),
            'html' => $html,
        ];
    }
}
