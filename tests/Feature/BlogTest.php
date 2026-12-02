<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BlogTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/hennabox-blog-'.uniqid();
        File::ensureDirectoryExists($this->dir);
        config(['hennabox.blog_path' => $this->dir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function writePost(string $file, string $text): void
    {
        file_put_contents($this->dir.'/'.$file, $text);
    }

    public function test_no_posts_yet(): void
    {
        $this->get('/blog')->assertOk()->assertSee('Messy Look')->assertSee('No posts yet. Check back soon.');
    }

    public function test_posts_list_and_page(): void
    {
        $this->writePost('henna-for-grey-hair.md', "---\ntitle: Henna for grey hair\ndate: 2026-11-20\ndescription: How fresh henna covers grey.\n---\n\nFresh henna **covers grey** well.\n\n## Steps\n\n- Wash\n- Apply\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1))");
        $this->writePost('older-post.md', "---\ntitle: An older post\ndate: 2026-10-01\n---\n\nOld text.");
        $this->writePost('secret.md', "---\ntitle: Secret draft\ndraft: true\n---\n\nHidden.");
        $this->writePost('later.md', "---\ntitle: Not yet\ndate: 2099-01-01\n---\n\nLater.");
        $this->writePost('Bad Name.md', "---\ntitle: Bad file name\n---\n\nX");
        $this->writePost('README.md', "# How to write posts");

        $this->get('/blog')->assertOk()
            ->assertSeeInOrder(['Henna for grey hair', 'How fresh henna covers grey.', 'An older post'])
            ->assertDontSee('Secret draft')->assertDontSee('Not yet')->assertDontSee('Bad file name')->assertDontSee('How to write posts');

        $page = $this->get('/blog/henna-for-grey-hair')->assertOk()
            ->assertSee('<title>Henna for grey hair · Messy Look</title>', false)
            ->assertSee('<strong>covers grey</strong>', false)
            ->assertSee('<h2>Steps</h2>', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('An older post');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $page->getContent());
        $this->assertStringNotContainsString('href="javascript:', $page->getContent());

        $this->get('/blog/secret')->assertNotFound();
        $this->get('/blog/later')->assertNotFound();
        $this->get('/blog/nothing-here')->assertNotFound()->assertSee('Page not found');

        $this->get('/sitemap.xml')->assertSee('/blog/henna-for-grey-hair</loc><lastmod>2026-11-20</lastmod>', false)
            ->assertDontSee('/blog/secret');
    }
}
