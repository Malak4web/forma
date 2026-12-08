<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Services\YouTubeSyncService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YouTubeSyncTest extends TestCase
{
    public function test_all_seeded_homepage_and_drive_exercises_have_playable_video_urls(): void
    {
        $exercises = Exercise::all();
        $this->assertCount(73, $exercises);

        foreach ($exercises as $ex) {
            $this->assertNotEmpty($ex->video_url, "Exercise {$ex->slug} is missing video_url");
        }

        // Original homepage exercises linked to YouTube or Drive
        $this->assertStringContainsString('youtube.com/shorts/fFiAFOdA3Ck', Exercise::where('slug', 'climbers')->firstOrFail()->video_url);
        $this->assertStringContainsString('drive.google.com/file/d/', Exercise::where('slug', 'bench-press')->firstOrFail()->video_url);
        $this->assertSame('back', Exercise::where('slug', 'barbell-row')->firstOrFail()->category);
    }

    public function test_youtube_categorizer_classifies_all_series_accurately(): void
    {
        $cases = [
            ['طبق الكشري ده = ساعة جري 🔥 #shorts', 'food'],
            ['ربع الفطيرة دي = 45 دقيقة جري 🔥 #shorts', 'food'],
            ['دماغك اتجمدت من الآيس كريم؟ ده السبب 😳 #shorts', 'body'],
            ['قهوة بالليل؟ مخك بيتخدع بالطريقة دي 😳 #shorts', 'body'],
            ['رقبتك بتوجعك من الموبايل؟ 🔥 #shorts', 'pain'],
            ['روتين مرونة ١٠ دقايق لو بتقعد كتير | رقبة وضهر ووسط', 'pain'],
            ['التجديف بالبار، من أقوى تمارين الضهر. 🔥 #shorts', 'back'],
            ['الباك إكستنشن، أقوى تمرين لأسفل الضهر. 🔥 #shorts', 'back'],
            ['تمرين من البيت هيخسّسك الكرش 🔥 #shorts', 'belly'],
            ['3 تمارين للجناب ووسط مشدود 🔥 رشن تويست', 'belly'],
            ['السكوات ملك تمارين الرجل، بس أغلب الناس بتعمله غلط. 🔥 #shorts', 'legs'],
            ['تمرين من البيت هيخسّسك الفخاد 🔥 #shorts', 'legs'],
            ['البايسبس بالبار، التمرين الأساسي لعضلة الدراع. 🔥 #shorts', 'upper'],
            ['3 أنواع ضغط لصدر عريض من غير جيم 💪', 'upper'],
            ['احرق دهون من غير ما تنزل 🔥 3 تمارين كارديو في البيت', 'cardio'],
            ['تمرين من البيت هيخسّسك من غير نط 🔥 #shorts', 'cardio'],
        ];

        foreach ($cases as [$title, $expected]) {
            $this->assertSame($expected, YouTubeSyncService::categorize($title), "Failed for title: {$title}");
        }
    }

    public function test_rss_sync_imports_new_videos_and_is_idempotent(): void
    {
        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->sampleRss(), 200, ['Content-Type' => 'application/xml']),
        ]);

        /** @var YouTubeSyncService $sync */
        $sync = app(YouTubeSyncService::class);
        $first = $sync->sync(false);

        $this->assertSame(2, $first['fetched']);
        $this->assertSame(1, $first['created']); // cnFkoN3QJDE is new; fFiAFOdA3Ck already linked to climbers
        $this->assertSame(1, $first['updated']); // climbers gets description/published_at enriched

        $newEx = Exercise::where('youtube_id', 'cnFkoN3QJDE')->firstOrFail();
        $this->assertSame('back', $newEx->category);
        $this->assertSame('youtube', $newEx->source);
        $this->assertSame('https://www.youtube.com/shorts/cnFkoN3QJDE', $newEx->video_url);
        $this->assertNotEmpty($newEx->tips);
        $this->assertStringNotContainsString('#shorts', $newEx->title);

        // Second run should skip both without duplicating
        $second = $sync->sync(false);
        $this->assertSame(0, $second['created']);
        $this->assertSame(0, $second['updated']);
        $this->assertSame(2, $second['skipped']);
    }

    public function test_admin_can_trigger_youtube_sync_endpoint(): void
    {
        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($this->sampleRss(), 200, ['Content-Type' => 'application/xml']),
        ]);

        $guest = User::factory()->create();
        $this->actingAs($guest)->postJson('/api/admin/exercises/sync-youtube')->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->postJson('/api/admin/exercises/sync-youtube')
            ->assertOk()
            ->assertJsonPath('stats.fetched', 2)
            ->assertJsonPath('stats.created', 1)
            ->assertJsonStructure(['stats', 'last_youtube_sync']);
    }

    private function sampleRss(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
 <entry>
  <yt:videoId>cnFkoN3QJDE</yt:videoId>
  <title>التجديف بالبار، من أقوى تمارين الضهر. 🔥 #shorts</title>
  <link rel="alternate" href="https://www.youtube.com/shorts/cnFkoN3QJDE"/>
  <published>2026-12-08T11:00:04+00:00</published>
  <media:group>
   <media:description>التجديف بالبار، من أقوى تمارين الضهر.

1️⃣ اثني ركبتك شوية، وميّل بجسمك لقدام وضهرك مفرود.
2️⃣ اسحب البار ناحية بطنك، وكوعك ماشي لورا.

👍 لو استفدت دوس لايك
#فورمة #تمارين</media:description>
  </media:group>
 </entry>
 <entry>
  <yt:videoId>fFiAFOdA3Ck</yt:videoId>
  <title>تمرين من البيت هيخسّسك الكرش 🔥 #shorts</title>
  <link rel="alternate" href="https://www.youtube.com/shorts/fFiAFOdA3Ck"/>
  <published>2026-11-15T11:00:04+00:00</published>
  <media:group>
   <media:description>3 تمارين من البيت للكرش.</media:description>
  </media:group>
 </entry>
</feed>
XML;
    }
}
