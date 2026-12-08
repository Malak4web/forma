<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\Plan;
use App\Models\Program;
use App\Models\Setting;
use App\Support\FoodsCatalog;
use App\Support\SeoCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function spa(Request $request): Response
    {
        if ($request->is('api/*')) {
            return response(json_encode(['message' => 'Not found']), 404, ['Content-Type' => 'application/json']);
        }

        $spa = public_path('index.html');
        if (! is_file($spa)) {
            return response(view('welcome')->render(), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        $base = rtrim($request->getSchemeAndHttpHost(), '/');
        $meta = SeoCatalog::forPath($request->getPathInfo(), $base);
        $html = (string) file_get_contents($spa);

        $gsc = (string) config('forma.gsc_verification', '');
        if ($gsc === '') {
            try {
                $gsc = (string) Setting::get('seo.gsc_verification', '');
            } catch (\Throwable) {
                $gsc = '';
            }
        }

        $e = fn (string $v) => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Replace static <title> and <meta name="description">
        $html = preg_replace('/<title>.*?<\/title>/si', '<title>'.$e($meta['title']).'</title>', $html, 1) ?? $html;
        $html = preg_replace(
            '/<meta\s+name="description"\s+content="[^"]*"\s*\/?>/i',
            '<meta name="description" content="'.$e($meta['description']).'" />',
            $html,
            1
        ) ?? $html;

        $ldJson = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => $meta['graph'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $headLines = [
            '<meta name="robots" content="'.$e($meta['robots']).'" />',
            '<link rel="canonical" href="'.$e($meta['canonical']).'" />',
            '<link rel="alternate" type="text/plain" title="LLMs.txt" href="'.$e($base).'/llms.txt" />',
            '<meta property="og:site_name" content="'.$e(SeoCatalog::SITE_NAME).'" />',
            '<meta property="og:locale" content="ar_EG" />',
            '<meta property="og:type" content="'.$e($meta['og_type']).'" />',
            '<meta property="og:title" content="'.$e($meta['title']).'" />',
            '<meta property="og:description" content="'.$e($meta['description']).'" />',
            '<meta property="og:url" content="'.$e($meta['canonical']).'" />',
            '<meta property="og:image" content="'.$e($meta['image']).'" />',
            '<meta property="og:image:alt" content="'.$e($meta['title']).'" />',
            '<meta name="twitter:card" content="summary_large_image" />',
            '<meta name="twitter:title" content="'.$e($meta['title']).'" />',
            '<meta name="twitter:description" content="'.$e($meta['description']).'" />',
            '<meta name="twitter:image" content="'.$e($meta['image']).'" />',
        ];
        if ($gsc !== '') {
            $headLines[] = '<meta name="google-site-verification" content="'.$e($gsc).'" />';
        }
        $headLines[] = '<script id="forma-ld" type="application/ld+json">'.$ldJson.'</script>';

        $injection = "\n    ".implode("\n    ", $headLines)."\n  </head>";
        $html = preg_replace('/<\/head>/i', $injection, $html, 1) ?? $html;

        // Semantic <noscript> AEO/GEO answer-first HTML for non-JS AI crawlers
        if ($meta['status'] === 200 && ! str_contains($meta['robots'], 'noindex')) {
            $sections = [
                '<h1>'.$e($meta['h1']).'</h1>',
                '<p>'.$e($meta['body']).'</p>',
            ];
            if (! empty($meta['facts'])) {
                $lis = implode('', array_map(fn (string $f) => '<li>'.$e($f).'</li>', $meta['facts']));
                $sections[] = '<ul>'.$lis.'</ul>';
            }
            if (! empty($meta['steps'])) {
                $lis = implode('', array_map(fn (string $st) => '<li>'.$e($st).'</li>', $meta['steps']));
                $sections[] = '<section><h2>خطوات ونصايح الأداء الصحيح</h2><ol>'.$lis.'</ol></section>';
            }
            if (! empty($meta['faqs'])) {
                $dls = implode('', array_map(
                    fn (array $f) => '<dt><strong>'.$e($f['q']).'</strong></dt><dd>'.$e($f['a']).'</dd>',
                    $meta['faqs']
                ));
                $sections[] = '<section><h2>أسئلة شائعة</h2><dl>'.$dls.'</dl></section>';
            }
            if (! empty($meta['links'])) {
                $as = implode('', array_map(
                    fn (array $l) => '<li><a href="'.$e($base.$l[1]).'">'.$e($l[0]).'</a></li>',
                    $meta['links']
                ));
                $sections[] = '<section><ul>'.$as.'</ul></section>';
            }
            $sections[] = '<nav><a href="'.$e($base).'/">الرئيسية</a> · '
                .'<a href="'.$e($base).'/programs">البرامج</a> · '
                .'<a href="'.$e($base).'/library">مكتبة التمارين</a> · '
                .'<a href="'.$e($base).'/training">أنظمة التدريب</a> · '
                .'<a href="'.$e($base).'/diets">أنظمة الأكل</a> · '
                .'<a href="'.$e($base).'/calories">دليل سعرات الأكل المصري</a> · '
                .'<a href="'.$e($base).'/tools">حاسبات اللياقة</a> · '
                .'<a href="'.$e($base).'/calculator">حاسبة السعرات</a> · '
                .'<a href="'.$e($base).'/pricing">الباقات</a> · '
                .'<a href="'.$e($base).'/about">عن فورمة</a></nav>';

            $noscript = '<noscript><main dir="rtl" lang="ar-EG" style="max-width:720px;margin:2rem auto;padding:1rem;font-family:sans-serif">'
                .implode('', $sections)
                .'</main></noscript>';
            $html = preg_replace('/<div id="app"><\/div>/i', '<div id="app"></div>'.$noscript, $html, 1) ?? $html;
        }

        return response($html, $meta['status'], [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    public function robots(Request $request): Response
    {
        $base = rtrim($request->getSchemeAndHttpHost(), '/');
        $body = implode("\n", [
            '# FORMA (فورمة) — Search & AI Crawlers',
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            'Disallow: /account',
            'Disallow: /coach',
            'Disallow: /progress',
            'Disallow: /checkout',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /free-plan',
            'Disallow: /workout/',
            '',
            '# Explicitly allow AI search & citation crawlers (GEO / AEO)',
            'User-agent: GPTBot',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            'User-agent: OAI-SearchBot',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            'User-agent: ChatGPT-User',
            'Allow: /',
            '',
            'User-agent: ClaudeBot',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            'User-agent: Claude-SearchBot',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            'User-agent: Claude-Web',
            'Allow: /',
            '',
            'User-agent: PerplexityBot',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            'User-agent: Google-Extended',
            'Allow: /',
            '',
            'User-agent: Applebot-Extended',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            'User-agent: Meta-ExternalAgent',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            'User-agent: Amazonbot',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            'User-agent: DuckAssistBot',
            'Allow: /',
            '',
            'User-agent: Bingbot',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api/',
            '',
            "# LLMs: {$base}/llms.txt",
            "Sitemap: {$base}/sitemap.xml",
            '',
        ]);

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function sitemap(Request $request): Response
    {
        $base = rtrim($request->getSchemeAndHttpHost(), '/');
        $today = now()->toDateString();

        $urls = [
            ['loc' => $base.'/', 'lastmod' => $today, 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => $base.'/programs', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $base.'/training', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $base.'/diets', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $base.'/library', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $base.'/calories', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $base.'/tools', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.85'],
            ['loc' => $base.'/calculator', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => $base.'/pricing', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => $base.'/about', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.6'],
        ];

        foreach (array_keys(SeoCatalog::DIETS) as $slug) {
            $urls[] = ['loc' => "{$base}/diets/{$slug}", 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.8'];
        }

        foreach (array_keys(SeoCatalog::TRAININGS) as $slug) {
            $urls[] = ['loc' => "{$base}/training/{$slug}", 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.8'];
        }

        foreach (array_keys(FoodsCatalog::ITEMS) as $slug) {
            $urls[] = ['loc' => "{$base}/calories/{$slug}", 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.8'];
        }

        foreach (array_keys(FoodsCatalog::TOOLS) as $slug) {
            $urls[] = ['loc' => "{$base}/tools/{$slug}", 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.8'];
        }

        try {
            foreach (Program::where('is_active', true)->orderBy('sort')->get(['slug', 'updated_at']) as $p) {
                $urls[] = [
                    'loc' => "{$base}/programs/{$p->slug}",
                    'lastmod' => $p->updated_at?->toDateString() ?? $today,
                    'changefreq' => 'weekly',
                    'priority' => '0.85',
                ];
            }
            foreach (Exercise::where('is_active', true)->orderBy('sort')->get(['slug', 'updated_at']) as $ex) {
                $urls[] = [
                    'loc' => "{$base}/library/{$ex->slug}",
                    'lastmod' => $ex->updated_at?->toDateString() ?? $today,
                    'changefreq' => 'monthly',
                    'priority' => '0.75',
                ];
            }
        } catch (\Throwable) {
            // keep static + diet + training URLs if DB unavailable
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($urls as $u) {
            $loc = htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8');
            $xml[] = "  <url><loc>{$loc}</loc><lastmod>{$u['lastmod']}</lastmod><changefreq>{$u['changefreq']}</changefreq><priority>{$u['priority']}</priority></url>";
        }
        $xml[] = '</urlset>';

        return response(implode("\n", $xml)."\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function llms(Request $request): Response
    {
        $base = rtrim($request->getSchemeAndHttpHost(), '/');
        $lines = [
            '# فورمة (FORMA)',
            '',
            '> منصة تدريب وتغذية أونلاين مصرية بالعامية المصرية مع الكوتش المقنّع: برامج تمرين من البيت والجيم بفيديوهات شرح لكل تمرين، 11 نظام غذائي بخطط 30 يوم، 11 نظام تدريب بجدول 4 أسابيع، وحاسبة سعرات حرارية مجانية.',
            '',
            '## اللغة والجمهور',
            '- اللغة: العربية (العامية المصرية `ar-EG`)، مع إبقاء أسماء التمارين بالإنجليزية (Squat، Bench Press، Plank...).',
            '- الجمهور: مصر والوطن العربي — مبتدئين ومتوسطين ومتقدمين (تمرين من البيت بدون أدوات أو في الجيم).',
            '- الدفع المحلي في مصر: فودافون كاش وInstaPay.',
            '- تنبيه صحي: الأرقام والسعرات تقريبية وإرشادية وليست بديلاً عن الطبيب. في حالة الألم الشديد أو المستمر يُنصح بمراجعة طبيب.',
            '',
            '## الصفحات الأساسية',
            "- [الرئيسية]({$base}/): نظرة عامة على برامج فورمة والتحولات والأسئلة الشائعة.",
            "- [حاسبة السعرات ونظام الأكل المجاني]({$base}/calculator): حساب السعرات والماكروز وتوليد خطة أكل مبدئية مجانًا.",
            "- [برامج التمرين من البيت]({$base}/programs): تحدّي 30 يوم، 10 دقايق في اليوم، من غير نط، وضهر ورقبة من غير وجع.",
            "- [مكتبة التمارين بالفيديو]({$base}/library): أكتر من 120 فيديو قصير (قناة يوتيوب @forma22 بتتحدث يوميًا + فيديوهات فورمة الخاصة) متصنّفين في 8 أقسام: الكرش والبطن، رجل وأرداف، الضهر، صدر وكتف ودراع، كارديو وحرق، وجع وإطالة، الأكلة دي محتاجة كام؟، وجوه جسمك.",
            "- [أنظمة التدريب — 11 نظام]({$base}/training): جداول 4 أسابيع مفصّلة بفيديو لكل تمرين.",
            "- [أنظمة الأكل — 11 نظام]({$base}/diets): خطط 30 يوم بالمسموح والممنوع وقائمة المشتريات.",
            "- [دليل سعرات الأكل المصري وحاسبة الوجبات]({$base}/calories): 44 أكلة ومشروب مصري وعادي بسعراتها والماكروز والبديل الأصح وحاسبة تجميع الطبق.",
            "- [حاسبات اللياقة المجانية]({$base}/tools): حاسبة البروتين، نسبة الدهون (US Navy)، الوزن المثالي والـ BMI، والمية اليومية.",
            "- [الباقات والأسعار]({$base}/pricing): باقة مجانية + تحدّي 30 يوم + فورمة PRO.",
            "- [عن فورمة ومنهجية الحسابات]({$base}/about): معادلة Mifflin-St Jeor، US Navy، وإخلاء المسؤولية الطبي.",
            '',
            '## أنظمة الأكل (11 نظام)',
        ];
        foreach (SeoCatalog::DIETS as $slug => $d) {
            $lines[] = "- [{$d['name']} ({$d['en']})]({$base}/diets/{$slug}): {$d['tagline']}";
        }
        $lines[] = '';
        $lines[] = '## أنظمة التدريب (11 نظام)';
        foreach (SeoCatalog::TRAININGS as $slug => $t) {
            $lines[] = "- [{$t['name']} ({$t['en']})]({$base}/training/{$slug}): {$t['tagline']} ({$t['days']} أيام/أسبوع · {$t['minutes']} دقيقة · {$t['place']}).";
        }
        $lines[] = '';
        $lines[] = '## النسخة الكاملة';
        $lines[] = "- [llms-full.txt]({$base}/llms-full.txt): تفاصيل البرامج والأسعار والتمارين والأسئلة الشائعة.";
        $lines[] = '';
        $lines[] = '## الحسابات الرسمية';
        foreach (SeoCatalog::SOCIALS as $url) {
            $lines[] = "- {$url}";
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function llmsFull(Request $request): Response
    {
        $base = rtrim($request->getSchemeAndHttpHost(), '/');
        $lines = [rtrim((string) $this->llms($request)->getContent())];

        try {
            $programs = Program::where('is_active', true)->orderBy('sort')->get();
            if ($programs->isNotEmpty()) {
                $lines[] = '';
                $lines[] = '## برامج التمرين المنزلي التفصيلية';
                foreach ($programs as $p) {
                    $lines[] = "- **{$p->title}** ({$base}/programs/{$p->slug}): {$p->subtitle} — {$p->days} يوم، {$p->minutes} دقيقة يوميًا، مستوى {$p->level}. {$p->pitch}";
                }
            }

            $plans = Plan::where('is_active', true)->orderBy('sort')->get();
            if ($plans->isNotEmpty()) {
                $lines[] = '';
                $lines[] = '## الباقات والأسعار (بالجنيه المصري EGP)';
                foreach ($plans as $pl) {
                    $price = $pl->price == 0 ? 'مجاني' : "{$pl->price} ج.م";
                    $lines[] = "- **{$pl->name}** ({$price}): ".implode('، ', $pl->features ?? []);
                }
            }

            $exercises = Exercise::where('is_active', true)->orderBy('sort')->get();
            if ($exercises->isNotEmpty()) {
                $lines[] = '';
                $lines[] = '## مكتبة التمارين';
                foreach ($exercises as $ex) {
                    $m = $ex->muscles ? " — {$ex->muscles}" : '';
                    $lines[] = "- **{$ex->title}** ({$base}/library/{$ex->slug}): {$ex->hook}{$m}";
                }
            }
        } catch (\Throwable) {
            // ignore DB errors
        }

        $lines[] = '';
        $lines[] = '## دليل سعرات الأكل المصري (عيّنة)';
        foreach (FoodsCatalog::ITEMS as $slug => $f) {
            $lines[] = "- [{$f['name']} ({$f['en']})]({$base}/calories/{$slug}): {$f['unit']} = {$f['kcal']} سعرة ({$f['p']}g بروتين · {$f['c']}g كارب · {$f['f']}g دهون).";
        }

        $lines[] = '';
        $lines[] = '## الأسئلة الشائعة (FAQ)';
        foreach (SeoCatalog::FAQS as $f) {
            $lines[] = "- **{$f['q']}** {$f['a']}";
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function indexNowKey(string $key): Response
    {
        abort_unless($key === (string) config('forma.indexnow_key'), 404);

        return response($key, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
