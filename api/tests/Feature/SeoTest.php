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
        $res->assertSee('User-agent: OAI-SearchBot');
        $res->assertSee('User-agent: PerplexityBot');
        $res->assertSee('User-agent: ClaudeBot');
        $res->assertSee('User-agent: Claude-SearchBot');
        $res->assertSee('User-agent: Applebot-Extended');
        $res->assertSee('User-agent: Meta-ExternalAgent');
        $res->assertSee('User-agent: DuckAssistBot');
        $res->assertSee('# LLMs:');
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

    public function test_aeo_and_geo_schemas_cover_search_action_video_embed_and_faq(): void
    {
        $home = SeoCatalog::forPath('/', 'https://forma.test');
        $types = array_column($home['graph'], '@type');
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
        $this->assertContains('FAQPage', $types);
        $this->assertNotEmpty($home['faqs']);
        $this->assertNotEmpty($home['facts']);

        $website = collect($home['graph'])->firstWhere('@type', 'WebSite');
        $this->assertSame('SearchAction', $website['potentialAction']['@type']);

        // YouTube exercise gets embedUrl + HowTo + FAQPage
        $climbers = SeoCatalog::forPath('/library/climbers', 'https://forma.test');
        $climbersVideo = collect($climbers['graph'])->firstWhere('@type', 'VideoObject');
        $this->assertStringContainsString('youtube.com/embed/fFiAFOdA3Ck', $climbersVideo['embedUrl']);
        $this->assertContains('HowTo', array_column($climbers['graph'], '@type'));
        $this->assertContains('FAQPage', array_column($climbers['graph'], '@type'));

        // Drive exercise gets contentUrl (/api/media/drive/...)
        $squat = SeoCatalog::forPath('/library/squat', 'https://forma.test');
        $squatVideo = collect($squat['graph'])->firstWhere('@type', 'VideoObject');
        $this->assertStringContainsString('/api/media/drive/', $squatVideo['contentUrl']);

        // Food reel gets Article + VideoObject (not HowTo)
        $koshariReel = SeoCatalog::forPath('/library/koshari', 'https://forma.test');
        $koshariTypes = array_column($koshariReel['graph'], '@type');
        $this->assertContains('Article', $koshariTypes);
        $this->assertNotContains('HowTo', $koshariTypes);

        // Calories page gets NutritionInformation + FAQPage + structured facts
        $koshariFood = SeoCatalog::forPath('/calories/koshari', 'https://forma.test');
        $this->assertContains('NutritionInformation', array_column($koshariFood['graph'], '@type'));
        $this->assertContains('FAQPage', array_column($koshariFood['graph'], '@type'));
        $this->assertNotEmpty($koshariFood['facts']);
    }
}
