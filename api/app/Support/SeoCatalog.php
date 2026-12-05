<?php

namespace App\Support;

use App\Models\Exercise;
use App\Models\Plan;
use App\Models\Program;

/**
 * Central SEO + GEO (Generative Engine Optimization) metadata, Schema.org JSON-LD,
 * and semantic fallback generator for FORMA.
 */
class SeoCatalog
{
    public const SITE_NAME = 'فورمة — FORMA';

    public const DEFAULT_IMAGE = '/img/cover-1640.webp';

    public const SOCIALS = [
        'https://www.tiktok.com/@forma2a',
        'https://www.youtube.com/@forma22',
        'https://www.instagram.com/form_aar/',
        'https://www.facebook.com/profile.php?id=61595898096528',
    ];

    public const DIETS = [
        'keto' => ['name' => 'الكيتو', 'en' => 'KETO', 'tagline' => 'دهون كتير، كارب قريب من الصفر — جسمك يتعلّم يحرق الدهون بدل السكر.'],
        'intermittent-fasting' => ['name' => 'الصيام المتقطع', 'en' => 'INTERMITTENT FASTING 16:8', 'tagline' => '16 ساعة صيام و8 ساعات أكل — مش مهم بس «إيه» بتاكل، مهم «إمتى».'],
        'low-carb' => ['name' => 'اللو كارب', 'en' => 'LOW CARB', 'tagline' => 'مش صفر كارب زي الكيتو — كارب قليل وذكي، وتعيش حياتك عادي.'],
        'carnivore' => ['name' => 'الكارنيفور', 'en' => 'CARNIVORE', 'tagline' => 'لحوم وبيض وسمك وبس. أقصى نظام في القايمة — ومش للمبتدئين.'],
        'mediterranean' => ['name' => 'المتوسطي', 'en' => 'MEDITERRANEAN', 'tagline' => 'أكل البحر المتوسط: زيت زيتون، سمك، خضار وحبوب كاملة — أصح نظام للقلب.'],
        'plant-based' => ['name' => 'النباتي', 'en' => 'PLANT BASED', 'tagline' => 'من غير لحوم خالص — بروتين من البقول والحبوب، وطاقة من الأرض.'],
        'high-protein' => ['name' => 'هاي بروتين', 'en' => 'HIGH PROTEIN', 'tagline' => 'بروتين عالي في كل وجبة — للعضل والشبع والتنشيف.'],
        'dash' => ['name' => 'داش', 'en' => 'DASH', 'tagline' => 'نظام اتعمل مخصوص للضغط: ملح أقل، خضار وفاكهة أكتر، وقلب مرتاح.'],
        'carb-cycling' => ['name' => 'الكارب سايكلنج', 'en' => 'CARB CYCLING', 'tagline' => 'أيام كارب عالي مع التمرين التقيل، وأيام كارب قليل للحرق — تنشيف من غير ما تفصل.'],
        'paleo' => ['name' => 'الباليو', 'en' => 'PALEO', 'tagline' => 'كُل زي الإنسان الأول: لحمة وسمك وخضار وفاكهة ومكسرات — ومفيش أي حاجة مصنّعة.'],
        'tayyibat' => ['name' => 'الطيبات', 'en' => 'AL-TAYYIBAT', 'tagline' => 'نظام د. ضياء العوضي: كُل لما تجوع، وقايمة «طيّبات» واضحة، وممنوعات تبعد عنها خالص.'],
    ];

    public const TRAININGS = [
        'full-body' => ['name' => 'فول بادي', 'en' => 'FULL BODY', 'tagline' => 'الجسم كله في كل تمرينة، 3 أيام في الأسبوع — أحسن بداية لأي حد.', 'days' => 3, 'minutes' => '50–60', 'level' => 'مبتدئ', 'place' => 'جيم'],
        'upper-lower' => ['name' => 'أبر / لوور', 'en' => 'UPPER / LOWER', 'tagline' => 'يوم للنص الفوقاني ويوم للتحتاني — 4 أيام بتوازن مثالي بين الحجم والراحة.', 'days' => 4, 'minutes' => '60', 'level' => 'متوسط', 'place' => 'جيم'],
        'push-pull-legs' => ['name' => 'بوش بول ليجز', 'en' => 'PUSH · PULL · LEGS', 'tagline' => 'زقّ، شدّ، رجل — وكرّرهم. أشهر تقسيمة في الجيم لبناء العضل.', 'days' => 6, 'minutes' => '60–75', 'level' => 'متقدم', 'place' => 'جيم'],
        'bro-split' => ['name' => 'برو سبليت', 'en' => 'BRO SPLIT', 'tagline' => 'كل عضلة ليها يومها — صدر، ضهر، كتف، رجل، دراع. الكلاسيك بتاع كمال الأجسام.', 'days' => 5, 'minutes' => '60', 'level' => 'متوسط', 'place' => 'جيم'],
        'five-by-five' => ['name' => 'قوة 5×5', 'en' => '5 × 5 STRENGTH', 'tagline' => '3 تمارين بس، 5 مجموعات × 5 عدّات، وتزوّد الوزن كل مرة. أبسط طريق للقوة.', 'days' => 3, 'minutes' => '45', 'level' => 'مبتدئ', 'place' => 'جيم'],
        'german-volume' => ['name' => 'جيرمان فوليوم', 'en' => 'GERMAN VOLUME 10×10', 'tagline' => '10 مجموعات × 10 عدّات من نفس التمرين. حجم ضخم لكسر الثبات.', 'days' => 4, 'minutes' => '60', 'level' => 'متقدم', 'place' => 'جيم'],
        'hiit' => ['name' => 'هيت HIIT', 'en' => 'HIIT', 'tagline' => 'شغل عالي قصير وراحة قصيرة — حرق دهون ونَفَس في 20 دقيقة من البيت.', 'days' => 4, 'minutes' => '20–25', 'level' => 'متوسط', 'place' => 'من البيت'],
        'tabata' => ['name' => 'تاباتا', 'en' => 'TABATA', 'tagline' => '20 ثانية بأقصى ما عندك و10 راحة × 8 — أربع دقايق بتفرق.', 'days' => 3, 'minutes' => '16–20', 'level' => 'متقدم', 'place' => 'من البيت'],
        'calisthenics' => ['name' => 'كاليسثنكس', 'en' => 'CALISTHENICS', 'tagline' => 'وزن جسمك هو الحديد — من أول Push-Up لحد الـ Muscle-Up.', 'days' => 4, 'minutes' => '45', 'level' => 'متوسط', 'place' => 'من البيت'],
        'functional' => ['name' => 'فانكشنال', 'en' => 'FUNCTIONAL · AMRAP / EMOM', 'tagline' => 'تمارين بتحاكي حركة حياتك — دواير على الوقت: أكبر عدد جولات أو كل دقيقة.', 'days' => 3, 'minutes' => '30–40', 'level' => 'متوسط', 'place' => 'جيم'],
        'mobility' => ['name' => 'مرونة وإطالة', 'en' => 'MOBILITY', 'tagline' => '15 دقيقة في اليوم تفك التخشّب وتحمي ضهرك ومفاصلك — لكل الناس.', 'days' => 5, 'minutes' => '15', 'level' => 'سهل', 'place' => 'من البيت'],
    ];

    public const FAQS = [
        ['q' => 'محتاج أدوات أو جيم؟', 'a' => 'لأ. البرامج من البيت بوزن جسمك بس، وفيه أنظمة تدريب للجيم كمان لو بتروح جيم.'],
        ['q' => 'نظام الأكل ببلاش بجد؟', 'a' => 'آه. بتكتب بياناتك في حاسبة السعرات وبتاخد نظام أكل مبدئي فورًا. السعرات فيه تقريبية مش حسابات دكتور.'],
        ['q' => 'أنا مبتدئ خالص، ينفع؟', 'a' => 'ينفع. أول أسبوع خفيف، وكل تمرين ليه شرح وفيديو ونسخة أسهل.'],
        ['q' => 'بدفع إزاي؟', 'a' => 'فودافون كاش أو InstaPay. بتحوّل وترفع صورة الإيصال، وبنفعّل اشتراكك بعد ما نراجعه.'],
        ['q' => 'عندي وجع في الضهر أو الركبة؟', 'a' => 'فيه تمارين خفيفة ممكن تساعد، بس لو الوجع شديد أو مستمر اكشف عند دكتور الأول.'],
    ];

    private const NOINDEX_PREFIXES = [
        'admin', 'account', 'coach', 'progress', 'checkout', 'login', 'register', 'free-plan', 'workout',
    ];

    public static function forPath(string $rawPath, string $baseUrl): array
    {
        $base = rtrim($baseUrl, '/');
        $path = '/'.ltrim($rawPath, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        $seg = array_values(array_filter(explode('/', trim($path, '/'))));
        $first = $seg[0] ?? '';

        $baseGraph = [
            [
                '@type' => 'Organization',
                '@id' => $base.'/#organization',
                'name' => 'فورمة (FORMA)',
                'alternateName' => ['FORMA', 'فورمة', 'فورمه'],
                'url' => $base.'/',
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $base.'/icons/icon-512.png',
                    'width' => 512,
                    'height' => 512,
                ],
                'sameAs' => self::SOCIALS,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $base.'/#website',
                'url' => $base.'/',
                'name' => self::SITE_NAME,
                'inLanguage' => 'ar-EG',
                'publisher' => ['@id' => $base.'/#organization'],
            ],
        ];

        $meta = [
            'status' => 200,
            'title' => 'فورمة | اتمرن صح من البيت — برامج تمرين وأنظمة أكل وحاسبة سعرات',
            'description' => 'فورمة (FORMA) منصة تدريب أونلاين مصرية مع الكوتش المقنّع: برامج تمرين من البيت والجيم بفيديوهات لكل تمرين، 11 نظام أكل، 11 نظام تدريب، وحاسبة سعرات مجانية.',
            'canonical' => $base.($path === '/' ? '/' : $path),
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'og_type' => 'website',
            'image' => $base.self::DEFAULT_IMAGE,
            'graph' => $baseGraph,
            'h1' => 'فورمة — اتمرن صح من البيت والجيم',
            'body' => 'برامج تمرين يوم بيوم، مكتبة فيديوهات قصيرة، 11 نظام غذائي (كيتو، صيام متقطع، لو كارب، الطيبات...)، 11 نظام تدريب (فول بادي، بوش بول ليجز، كاليسثنكس، HIIT...)، وحاسبة سعرات مجانية.',
        ];

        // Private / auth / admin routes → noindex
        if (in_array($first, self::NOINDEX_PREFIXES, true)) {
            $meta['robots'] = 'noindex, nofollow';
            $meta['title'] = 'فورمة | FORMA';
            $meta['graph'] = $baseGraph;

            return $meta;
        }

        // Home
        if ($path === '/') {
            $meta['graph'][] = [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], self::FAQS),
            ];

            return $meta;
        }

        // Static public index pages
        $static = [
            '/library' => [
                'title' => 'مكتبة التمارين بالفيديو | فورمة',
                'description' => 'مكتبة تمارين فورمة بفيديوهات قصيرة وشرح مبسّط للكرش، الرجل، الصدر، الكتف، الكارديو، وإطالة الضهر والرقبة من البيت.',
                'h1' => 'مكتبة التمارين بالفيديو — فورمة',
                'body' => 'فيديوهات قصيرة لكل تمرين مع الجولات والوقت والنصايح عشان تتمرن صح من البيت من غير إصابات.',
            ],
            '/programs' => [
                'title' => 'برامج التمرين من البيت (30 يوم، 10 دقايق، من غير نط) | فورمة',
                'description' => 'برامج تمرين جاهزة من البيت بدون أدوات مع مؤقّت يوم بيوم ومتابعة تقدّم: تحدّي 30 يوم، 10 دقايق في اليوم، من غير نط، وضهر ورقبة من غير وجع.',
                'h1' => 'برامج التمرين من البيت — فورمة',
                'body' => 'اختر برنامجك وابدأ أول 3 أيام مجانًا مع مؤقّت يوم بيوم وتدرّج حِمل أسبوعي.',
            ],
            '/diets' => [
                'title' => '11 نظام أكل للتخسيس والتنشيف والعضل (خطة 30 يوم) | فورمة',
                'description' => 'دليل 11 نظام غذائي بخطط 30 يوم متظبطة على سعراتك: الكيتو، الصيام المتقطع 16:8، اللو كارب، هاي بروتين، المتوسطي، النباتي، داش، الباليو، الكارب سايكلنج، الكارنيفور، والطيبات.',
                'h1' => 'أنظمة الأكل — 11 نظام بخطة 30 يوم',
                'body' => 'مقارنة شاملة وخطط 30 يوم عملية بالمسموح والممنوع وقائمة المشتريات.',
            ],
            '/training' => [
                'title' => '11 نظام تدريب للجيم والبيت (برنامج 4 أسابيع بالفيديو) | فورمة',
                'description' => '11 نظام تدريب مشهور ببرامج 4 أسابيع وفيديوهات لكل تمرين: فول بادي، أبر/لوور، بوش بول ليجز، برو سبليت، 5×5، جيرمان فوليوم، HIIT، تاباتا، كاليسثنكس، فانكشنال، ومرونة.',
                'h1' => 'أنظمة التدريب — 11 نظام ببرنامج 4 أسابيع وفيديو لكل تمرين',
                'body' => 'جداول أسبوعية مفصّلة بالمجموعات والعدّات والراحة وتطوّر 4 أسابيع للجيم والبيت.',
            ],
            '/calculator' => [
                'title' => 'حاسبة السعرات الحرارية ونظام أكل ببلاش | فورمة',
                'description' => 'احسب سعراتك اليومية والماكروز (بروتين، كارب، دهون) ببلاش واختر نظامك الغذائي لتحصل على خطة أكل مبدئية متظبطة على وزنك وهدفك.',
                'h1' => 'حاسبة السعرات الحرارية ونظام الأكل المجاني',
                'body' => 'احسب احتياجك التقريبي من السعرات والماكروز للتخسيس أو التنشيف أو زيادة العضل.',
                'extra_ld' => [
                    '@type' => 'WebApplication',
                    'name' => 'حاسبة سعرات فورمة',
                    'applicationCategory' => 'HealthApplication',
                    'operatingSystem' => 'All',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EGP'],
                    'inLanguage' => 'ar-EG',
                ],
            ],
            '/pricing' => [
                'title' => 'باقات الاشتراك والأسعار | فورمة',
                'description' => 'اشترك في تحدّي 30 يوم أو فورمة PRO واحصل على كل البرامج كاملة، نظام أكل مفصّل، ومتابعة الوزن والكوتش. الدفع بفودافون كاش أو InstaPay.',
                'h1' => 'باقات فورمة والأسعار',
                'body' => 'ابدأ ببلاش أو افتح كل البرامج والمتابعة بالاشتراك الشهري أو تحدّي 30 يوم.',
            ],
            '/calories' => [
                'title' => 'دليل سعرات الأكل المصري وحاسبة الوجبات (44 أكلة) | فورمة',
                'description' => 'ابحث عن سعرات أي أكلة مصرية أو عادية (كشري، حواوشي، فول، طعمية، عيش بلدي، فراخ، كنافة...) واحسب مجموع وجبتك (سعرات، بروتين، كارب، دهون، ووقت الحرق) في ثانية.',
                'h1' => 'دليل سعرات الأكل المصري وحاسبة الوجبات',
                'body' => 'بحث فوري عن 44 أكلة ومشروب مصري وعادي مع السعرات والماكروز والبديل الأصح وحاسبة تجميع الطبق.',
                'extra_ld' => [
                    '@type' => 'WebApplication',
                    'name' => 'حاسبة سعرات الأكل المصري — فورمة',
                    'applicationCategory' => 'HealthApplication',
                    'operatingSystem' => 'All',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EGP'],
                    'inLanguage' => 'ar-EG',
                ],
            ],
            '/tools' => [
                'title' => 'حاسبات اللياقة المجانية (بروتين، نسبة دهون، BMI، مية) | فورمة',
                'description' => 'حاسبات مجانية سريعة من فورمة: احتياج البروتين اليومي، نسبة الدهون في الجسم (US Navy)، الوزن المثالي والـ BMI، واحتياج المية اليومي.',
                'h1' => 'حاسبات اللياقة المجانية — فورمة',
                'body' => 'احسب احتياجك اليومي من البروتين ونسبة الدهون والوزن المثالي والمية في ثواني.',
                'extra_ld' => [
                    '@type' => 'WebApplication',
                    'name' => 'حاسبات اللياقة — فورمة',
                    'applicationCategory' => 'HealthApplication',
                    'operatingSystem' => 'All',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EGP'],
                    'inLanguage' => 'ar-EG',
                ],
            ],
            '/about' => [
                'title' => 'عن فورمة (FORMA) ومنهجية الحسابات | فورمة',
                'description' => 'مين فورمة والكوتش المقنّع؟ منصة تدريب وتغذية أونلاين مصرية — منهجية حساب السعرات (Mifflin-St Jeor) ونسبة الدهون (US Navy) وإخلاء المسؤولية الطبي.',
                'h1' => 'عن فورمة (FORMA) والكوتش المقنّع',
                'body' => 'منصة تدريب وتغذية أونلاين مصرية بتقدّم برامج تمرين وأنظمة أكل وحاسبات مجانية بشفافية ومنهجية علمية.',
                'extra_ld' => [
                    '@type' => 'AboutPage',
                    'name' => 'عن فورمة (FORMA)',
                    'inLanguage' => 'ar-EG',
                ],
            ],
        ];

        if (isset($static[$path])) {
            $s = $static[$path];
            $meta['title'] = $s['title'];
            $meta['description'] = $s['description'];
            $meta['h1'] = $s['h1'];
            $meta['body'] = $s['body'];
            $meta['graph'][] = self::breadcrumb($base, [['الرئيسية', '/'], [$s['h1'], $path]]);
            if (! empty($s['extra_ld'])) {
                $meta['graph'][] = $s['extra_ld'];
            }
            if ($path === '/pricing') {
                try {
                    $plans = Plan::where('is_active', true)->orderBy('sort')->get();
                    if ($plans->isNotEmpty()) {
                        $meta['graph'][] = [
                            '@type' => 'ItemList',
                            'name' => 'باقات فورمة',
                            'itemListElement' => $plans->values()->map(fn ($pl, $idx) => [
                                '@type' => 'ListItem',
                                'position' => $idx + 1,
                                'item' => [
                                    '@type' => 'Product',
                                    'name' => $pl->name,
                                    'offers' => [
                                        '@type' => 'Offer',
                                        'price' => (string) $pl->price,
                                        'priceCurrency' => 'EGP',
                                        'availability' => 'https://schema.org/InStock',
                                    ],
                                ],
                            ])->all(),
                        ];
                    }
                } catch (\Throwable) {
                    // DB unavailable during build/boot; keep static schema
                }
            }

            return $meta;
        }

        // /diets/{slug}
        if ($first === 'diets' && count($seg) === 2 && isset(self::DIETS[$seg[1]])) {
            $d = self::DIETS[$seg[1]];
            $meta['title'] = "نظام {$d['name']} ({$d['en']}) — خطة 30 يوم | فورمة";
            $meta['description'] = "{$d['tagline']} خطة 30 يوم عملية بالمسموح والممنوع وقائمة المشتريات متظبطة على سعراتك.";
            $meta['og_type'] = 'article';
            $meta['image'] = $base.'/img/banners/calculator-960.webp';
            $meta['h1'] = "نظام {$d['name']} ({$d['en']})";
            $meta['body'] = $meta['description'];
            $meta['graph'][] = self::breadcrumb($base, [['الرئيسية', '/'], ['أنظمة الأكل', '/diets'], ["نظام {$d['name']}", $path]]);
            $meta['graph'][] = [
                '@type' => 'Article',
                'headline' => $meta['title'],
                'description' => $meta['description'],
                'inLanguage' => 'ar-EG',
                'image' => $meta['image'],
                'author' => ['@id' => $base.'/#organization'],
                'publisher' => ['@id' => $base.'/#organization'],
                'mainEntityOfPage' => $meta['canonical'],
            ];
            $meta['graph'][] = [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => "إيه هو نظام {$d['name']}؟",
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $d['tagline']],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => "إزاي أظبط كميات نظام {$d['name']} على سعراتي؟",
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => "تقدر تحسب سعراتك اليومية مجانًا من حاسبة فورمة ({$base}/calculator) وخطة الـ 30 يوم في نظام {$d['name']} هتتظبط تلقائيًا على احتياجك."],
                    ],
                ],
            ];

            return $meta;
        }

        // /training/{slug}
        if ($first === 'training' && count($seg) === 2 && isset(self::TRAININGS[$seg[1]])) {
            $t = self::TRAININGS[$seg[1]];
            $meta['title'] = "نظام {$t['name']} ({$t['en']}) — برنامج 4 أسابيع بالفيديو | فورمة";
            $meta['description'] = "{$t['tagline']} {$t['days']} أيام في الأسبوع · {$t['minutes']} دقيقة · مستوى {$t['level']} ({$t['place']}) مع فيديو شرح لكل تمرين.";
            $meta['og_type'] = 'article';
            $meta['image'] = $base.'/img/banners/challenge-960.webp';
            $meta['h1'] = "نظام {$t['name']} ({$t['en']})";
            $meta['body'] = $meta['description'];
            $meta['graph'][] = self::breadcrumb($base, [['الرئيسية', '/'], ['أنظمة التدريب', '/training'], ["نظام {$t['name']}", $path]]);
            $meta['graph'][] = [
                '@type' => 'HowTo',
                'name' => "برنامج {$t['name']} ({$t['en']}) — 4 أسابيع",
                'description' => $meta['description'],
                'inLanguage' => 'ar-EG',
                'image' => $meta['image'],
            ];
            $meta['graph'][] = [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => "نظام {$t['name']} كام يوم في الأسبوع؟",
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => "{$t['days']} أيام في الأسبوع، والتمرينة الواحدة بتاخد {$t['minutes']} دقيقة تقريبًا ({$t['place']})."],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => "هل نظام {$t['name']} مناسب لمستواي؟",
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => "المستوى المقترح لنظام {$t['name']} هو: {$t['level']}. {$t['tagline']}"],
                    ],
                ],
            ];

            return $meta;
        }

        // /calories/{slug}
        if ($first === 'calories' && count($seg) === 2 && isset(FoodsCatalog::ITEMS[$seg[1]])) {
            $f = FoodsCatalog::ITEMS[$seg[1]];
            $walk = max(3, (int) round($f['kcal'] / 4.5));
            $run = max(2, (int) round($f['kcal'] / 11));
            $meta['title'] = "سعرات {$f['name']} ({$f['en']}) — {$f['kcal']} سعرة | فورمة";
            $meta['description'] = "كام سعرة في {$f['name']}؟ {$f['unit']} فيها حوالي {$f['kcal']} سعرة حرارية، {$f['p']} جم بروتين، {$f['c']} جم كارب، {$f['f']} جم دهون، وتحتاج ~{$walk} دقيقة مشي أو {$run} دقيقة جري لحرقها. البديل الأصح: {$f['swap']}.";
            $meta['og_type'] = 'article';
            $meta['image'] = $base.'/img/banners/calculator-960.webp';
            $meta['h1'] = "سعرات {$f['name']} ({$f['en']})";
            $meta['body'] = $meta['description'];
            $meta['graph'][] = self::breadcrumb($base, [['الرئيسية', '/'], ['دليل سعرات الأكل', '/calories'], [$f['name'], $path]]);
            $meta['graph'][] = [
                '@type' => 'NutritionInformation',
                'name' => $f['name'],
                'servingSize' => $f['unit'],
                'calories' => "{$f['kcal']} calories",
                'proteinContent' => "{$f['p']} g",
                'carbohydrateContent' => "{$f['c']} g",
                'fatContent' => "{$f['f']} g",
            ];
            $meta['graph'][] = [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => "كام سعرة في {$f['name']}؟",
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => "{$f['unit']} من {$f['name']} فيها حوالي {$f['kcal']} سعرة حرارية ({$f['p']} جم بروتين، {$f['c']} جم كارب، {$f['f']} جم دهون) تقريبًا."],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => "محتاج كام دقيقة مشي أو جري لحرق {$f['name']}؟",
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => "لشخص وزنه ~80 كجم: حوالي {$walk} دقيقة مشي أو {$run} دقيقة جري تقريبًا. والبديل الأصح: {$f['swap']}."],
                    ],
                ],
            ];

            return $meta;
        }

        // /tools/{slug}
        if ($first === 'tools' && count($seg) === 2 && isset(FoodsCatalog::TOOLS[$seg[1]])) {
            $tl = FoodsCatalog::TOOLS[$seg[1]];
            $meta['title'] = "{$tl['name']} | فورمة";
            $meta['description'] = $tl['desc'];
            $meta['image'] = $base.'/img/banners/challenge-960.webp';
            $meta['h1'] = $tl['name'];
            $meta['body'] = $tl['desc'];
            $meta['graph'][] = self::breadcrumb($base, [['الرئيسية', '/'], ['الحاسبات', '/tools'], [$tl['name'], $path]]);
            $meta['graph'][] = [
                '@type' => 'WebApplication',
                'name' => $tl['name'],
                'description' => $tl['desc'],
                'applicationCategory' => 'HealthApplication',
                'operatingSystem' => 'All',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EGP'],
                'inLanguage' => 'ar-EG',
            ];

            return $meta;
        }

        // /library/{slug}
        if ($first === 'library' && count($seg) === 2) {
            try {
                $ex = Exercise::where('slug', $seg[1])->where('is_active', true)->first();
                if ($ex) {
                    $meta['title'] = "{$ex->title} — {$ex->hook} | فورمة";
                    $parts = array_filter([
                        $ex->hook,
                        $ex->muscles ? "العضلات: {$ex->muscles}" : null,
                        $ex->level ? "المستوى: {$ex->level}" : null,
                        'شرح بالفيديو مع الجولات والراحة ونصايح الأداء الصحيح.',
                    ]);
                    $meta['description'] = implode(' · ', $parts);
                    $meta['og_type'] = 'video.other';
                    $meta['image'] = $ex->thumb ? (str_starts_with($ex->thumb, 'http') ? $ex->thumb : $base.$ex->thumb) : $meta['image'];
                    $meta['h1'] = "{$ex->title} — {$ex->hook}";
                    $meta['body'] = $meta['description'];
                    $meta['graph'][] = self::breadcrumb($base, [['الرئيسية', '/'], ['مكتبة التمارين', '/library'], [$ex->title, $path]]);
                    $howTo = [
                        '@type' => 'HowTo',
                        'name' => "طريقة عمل تمرين {$ex->title}",
                        'description' => $meta['description'],
                        'image' => $meta['image'],
                        'inLanguage' => 'ar-EG',
                    ];
                    if (is_array($ex->tips) && count($ex->tips)) {
                        $howTo['step'] = array_map(fn ($tip, $i) => [
                            '@type' => 'HowToStep',
                            'position' => $i + 1,
                            'text' => $tip,
                        ], $ex->tips, array_keys($ex->tips));
                    }
                    $meta['graph'][] = $howTo;
                    if (! empty($ex->video_url)) {
                        $contentUrl = $ex->video_url;
                        if (preg_match('/drive\.google\.com\/file\/d\/([A-Za-z0-9_-]+)/', $contentUrl, $gm)) {
                            $contentUrl = "{$base}/api/media/drive/{$gm[1]}";
                        } elseif (str_starts_with($contentUrl, '/')) {
                            $contentUrl = $base.$contentUrl;
                        }
                        $meta['graph'][] = [
                            '@type' => 'VideoObject',
                            'name' => "{$ex->title} — {$ex->hook}",
                            'description' => $meta['description'],
                            'thumbnailUrl' => $meta['image'],
                            'uploadDate' => ($ex->updated_at ?? now())->toIso8601String(),
                            'duration' => 'PT'.max(10, (int) ($ex->seconds ?: 25)).'S',
                            'contentUrl' => $contentUrl,
                            'inLanguage' => 'ar-EG',
                        ];
                    }

                    return $meta;
                }
            } catch (\Throwable) {
                // fallback below
            }
        }

        // /programs/{slug}
        if ($first === 'programs' && count($seg) === 2) {
            try {
                $prog = Program::where('slug', $seg[1])->where('is_active', true)->with('plans')->first();
                if ($prog) {
                    $meta['title'] = "برنامج {$prog->title} ({$prog->days} يوم) | فورمة";
                    $meta['description'] = "{$prog->subtitle} — {$prog->pitch} ({$prog->minutes} دقيقة يوميًا · {$prog->level}).";
                    $meta['image'] = $prog->thumb ? (str_starts_with($prog->thumb, 'http') ? $prog->thumb : $base.$prog->thumb) : $meta['image'];
                    $meta['h1'] = "برنامج {$prog->title}";
                    $meta['body'] = $meta['description'];
                    $meta['graph'][] = self::breadcrumb($base, [['الرئيسية', '/'], ['البرامج', '/programs'], [$prog->title, $path]]);
                    $course = [
                        '@type' => 'Course',
                        'name' => $prog->title,
                        'description' => $meta['description'],
                        'provider' => ['@id' => $base.'/#organization'],
                        'inLanguage' => 'ar-EG',
                    ];
                    $plan = $prog->plans->where('is_active', true)->sortBy('price')->first();
                    if ($plan) {
                        $course['offers'] = [
                            '@type' => 'Offer',
                            'price' => (string) $plan->price,
                            'priceCurrency' => 'EGP',
                            'availability' => 'https://schema.org/InStock',
                        ];
                    }
                    $meta['graph'][] = $course;

                    return $meta;
                }
            } catch (\Throwable) {
                // fallback below
            }
        }

        // Unknown route → true 404 + noindex (prevents SPA soft-404s)
        $meta['status'] = 404;
        $meta['robots'] = 'noindex, nofollow';
        $meta['title'] = 'الصفحة مش موجودة | فورمة';
        $meta['description'] = 'الصفحة اللي بتدوّر عليها مش موجودة على موقع فورمة.';

        return $meta;
    }

    private static function breadcrumb(string $base, array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($item, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item[0],
                'item' => $base.($item[1] === '/' ? '/' : $item[1]),
            ], $items, array_keys($items)),
        ];
    }
}
