<?php

namespace Tests\Feature;

use App\Support\SeoCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_allows_search_and_ai_crawlers_and_points_to_sitemap(): void
    {
        $res = $this->get('/robots.txt');

        $res->assertOk();
        $res->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $res->assertSee('Disallow: /admin');
        $res->assertSee('User-agent: GPTBot');
        $res->assertSee('User-agent: PerplexityBot');
        $res->assertSee('User-agent: ClaudeBot');
        $res->assertSee('Sitemap:');
        $res->assertSee('/sitemap.xml');
    }

    public function test_sitemap_xml_contains_public_diets_and_training_pages(): void
    {
        $res = $this->get('/sitemap.xml');

        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $res->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);
        $res->assertSee('/diets/keto');
        $res->assertSee('/diets/tayyibat');
        $res->assertSee('/training/full-body');
        $res->assertSee('/calculator');
        $res->assertDontSee('/admin');
        $res->assertDontSee('/checkout');
    }

    public function test_llms_txt_and_llms_full_txt_serve_geo_markdown(): void
    {
        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('# فورمة (FORMA)')
            ->assertSee('/diets/keto')
            ->assertSee('/training/calisthenics');

        $this->get('/llms-full.txt')
            ->assertOk()
            ->assertSee('الأسئلة الشائعة (FAQ)');
    }

    public function test_seo_catalog_handles_public_private_and_404_routes(): void
    {
        $home = SeoCatalog::forPath('/', 'https://forma.test');
        $this->assertSame(200, $home['status']);
        $this->assertSame('https://forma.test/', $home['canonical']);
        $this->assertStringContainsString('index, follow', $home['robots']);

        $keto = SeoCatalog::forPath('/diets/keto', 'https://forma.test');
        $this->assertSame(200, $keto['status']);
        $this->assertStringContainsString('الكيتو', $keto['title']);

        $admin = SeoCatalog::forPath('/admin/orders', 'https://forma.test');
        $this->assertSame('noindex, nofollow', $admin['robots']);

        $missing = SeoCatalog::forPath('/does-not-exist', 'https://forma.test');
        $this->assertSame(404, $missing['status']);
        $this->assertSame('noindex, nofollow', $missing['robots']);
    }
}
