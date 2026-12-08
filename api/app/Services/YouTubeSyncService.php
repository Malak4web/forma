<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\Setting;
use App\Support\DriveExerciseCatalog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeSyncService
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';

    /**
     * Sync videos from FORMA's YouTube channel into the exercises table.
     *
     * @return array{fetched: int, created: int, updated: int, skipped: int}
     */
    public function sync(bool $full = false): array
    {
        $channelId = (string) config('forma.youtube_channel_id', 'UC02kStlIDZWBXtxZZ5Y4KJw');
        $handle = (string) config('forma.youtube_handle', '@forma22');

        $items = $this->fetchRss($channelId);

        if ($full) {
            $tabItems = $this->fetchChannelTabs($handle);
            // Merge: RSS items have richer descriptions & published_at, tab items have full history.
            foreach ($tabItems as $id => $tabItem) {
                if (! isset($items[$id])) {
                    $items[$id] = $tabItem;
                }
            }
        }

        $stats = $this->importVideos(array_values($items));

        Setting::put('youtube.last_sync_at', now()->toIso8601String());
        Setting::put('youtube.last_sync_stats', $stats);

        return $stats;
    }

    /**
     * Import a normalized list of YouTube video items into exercises (idempotent).
     *
     * @param  list<array<string, mixed>>  $videos
     * @return array{fetched: int, created: int, updated: int, skipped: int}
     */
    public function importVideos(array $videos): array
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $createdSlugs = [];

        $homepageByYtId = array_flip(DriveExerciseCatalog::HOMEPAGE_YOUTUBE_IDS);
        $nextSort = max(100, (int) Exercise::withTrashed()->max('sort') + 1);

        foreach ($videos as $item) {
            $ytId = trim((string) ($item['id'] ?? ''));
            $rawTitle = trim((string) ($item['title'] ?? ''));
            if ($ytId === '' || $rawTitle === '') {
                $skipped++;

                continue;
            }

            $description = trim((string) ($item['description'] ?? ''));
            $isShort = (bool) ($item['is_short'] ?? true);
            $url = (string) ($item['url'] ?? ($isShort
                ? "https://www.youtube.com/shorts/{$ytId}"
                : "https://www.youtube.com/watch?v={$ytId}"));
            $thumb = (string) ($item['thumb'] ?? "https://i.ytimg.com/vi/{$ytId}/hqdefault.jpg");
            $publishedAt = isset($item['published_at']) && $item['published_at']
                ? Carbon::parse($item['published_at'])
                : null;

            // Find existing by youtube_id, homepage slug mapping, or matching video_url
            $existing = Exercise::withTrashed()
                ->where('youtube_id', $ytId)
                ->orWhere('video_url', 'like', "%{$ytId}%")
                ->first();

            if (! $existing && isset($homepageByYtId[$ytId])) {
                $existing = Exercise::withTrashed()->where('slug', $homepageByYtId[$ytId])->first();
            }

            $cleanDesc = $this->cleanDescription($description);
            $tips = $this->extractTips($description);

            if ($existing) {
                if ($existing->trashed()) {
                    $skipped++;

                    continue;
                }

                $updates = [];
                if (empty($existing->youtube_id)) {
                    $updates['youtube_id'] = $ytId;
                }
                if (empty($existing->video_url)) {
                    $updates['video_url'] = $url;
                }
                if (empty($existing->published_at) && $publishedAt) {
                    $updates['published_at'] = $publishedAt;
                }
                if (empty($existing->description) && $cleanDesc !== null) {
                    $updates['description'] = $cleanDesc;
                }
                if (empty($existing->tips) && $tips !== null) {
                    $updates['tips'] = $tips;
                }

                if ($updates !== []) {
                    $existing->update($updates);
                    $updated++;
                } else {
                    $skipped++;
                }

                continue;
            }

            $title = $this->cleanTitle($rawTitle);
            $category = self::categorize($rawTitle, $description);
            $seconds = (int) ($item['seconds'] ?? ($isShort ? 35 : $this->guessLongSeconds($title)));

            $slug = 'yt-'.strtolower($ytId);
            Exercise::create([
                'slug' => $slug,
                'title' => $title,
                'hook' => $title,
                'category' => $category,
                'seconds' => $seconds,
                'sets' => in_array($category, ['food', 'body'], true) ? null : 3,
                'work_seconds' => in_array($category, ['food', 'body'], true) ? null : 40,
                'rest_seconds' => in_array($category, ['food', 'body'], true) ? null : 20,
                'level' => $this->guessLevel($category, $title),
                'muscles' => $this->guessMuscles($category, $title),
                'equipment' => $this->guessEquipment($category, $title),
                'tips' => $tips,
                'description' => $cleanDesc,
                'thumb' => $thumb,
                'video_url' => $url,
                'source' => 'youtube',
                'youtube_id' => $ytId,
                'published_at' => $publishedAt,
                'is_home' => ! in_array($category, ['food', 'body'], true),
                'is_active' => true,
                'sort' => $nextSort++,
            ]);
            $created++;
            $createdSlugs[] = $slug;
        }

        return [
            'fetched' => count($videos),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'created_slugs' => $createdSlugs,
        ];
    }

    /**
     * Fetch latest 15 videos from YouTube's official Atom RSS feed (fast, no API key needed).
     *
     * @return array<string, array<string, mixed>>
     */
    public function fetchRss(string $channelId): array
    {
        $url = 'https://www.youtube.com/feeds/videos.xml?channel_id='.urlencode($channelId);

        $response = Http::timeout(15)
            ->connectTimeout(8)
            ->withHeaders(['User-Agent' => self::USER_AGENT])
            ->get($url);

        if (! $response->successful()) {
            Log::warning('YouTube RSS fetch failed', ['status' => $response->status(), 'channel' => $channelId]);

            return [];
        }

        return $this->parseRssXml($response->body());
    }

    /**
     * Parse YouTube Atom XML feed into normalized items keyed by video ID.
     *
     * @return array<string, array<string, mixed>>
     */
    public function parseRssXml(string $xmlString): array
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $xml) {
            return [];
        }

        $items = [];
        foreach ($xml->entry as $entry) {
            $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
            $media = $entry->children('http://search.yahoo.com/mrss/');

            $id = trim((string) ($yt->videoId ?? ''));
            if ($id === '') {
                continue;
            }

            $link = '';
            foreach ($entry->link as $l) {
                $href = (string) ($l['href'] ?? '');
                if ($href !== '') {
                    $link = $href;
                    break;
                }
            }

            $isShort = str_contains($link, '/shorts/') || str_contains(strtolower((string) $entry->title), '#short');
            $group = $media->group ?? null;
            $description = $group ? (string) ($group->description ?? '') : '';

            $items[$id] = [
                'id' => $id,
                'title' => trim((string) $entry->title),
                'url' => $link ?: ($isShort ? "https://www.youtube.com/shorts/{$id}" : "https://www.youtube.com/watch?v={$id}"),
                'thumb' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg",
                'description' => $description,
                'published_at' => (string) ($entry->published ?? ''),
                'is_short' => $isShort,
            ];
        }

        return $items;
    }

    /**
     * Scrape all Shorts + Long videos from a channel handle using ytInitialData + InnerTube continuation.
     *
     * @return array<string, array<string, mixed>>
     */
    public function fetchChannelTabs(string $handle): array
    {
        $handle = ltrim($handle, '/');
        if (! str_starts_with($handle, '@')) {
            $handle = '@'.$handle;
        }

        $all = [];
        foreach (['shorts' => true, 'videos' => false] as $tab => $isShort) {
            $url = "https://www.youtube.com/{$handle}/{$tab}";
            try {
                $res = Http::timeout(20)
                    ->connectTimeout(10)
                    ->withHeaders([
                        'User-Agent' => self::USER_AGENT,
                        'Accept-Language' => 'ar,en;q=0.9',
                        'Cookie' => 'CONSENT=YES+cb; SOCS=CAESHAgBEhJnd3NfMjAyMzA4MTAtMF9SQzIaAmVuIAEaBgiAo_CmBg',
                    ])
                    ->get($url);

                if (! $res->successful()) {
                    continue;
                }

                $html = $res->body();
                if (! preg_match('/var ytInitialData = (\{.+?\});<\/script>/s', $html, $m)) {
                    continue;
                }

                $data = json_decode($m[1], true);
                if (! is_array($data)) {
                    continue;
                }

                $apiKey = null;
                if (preg_match('/"INNERTUBE_API_KEY":"([^"]+)"/', $html, $km)) {
                    $apiKey = $km[1];
                }

                $tokens = [];
                $this->extractFromInitialData($data, $all, $tokens, $isShort);

                $seen = [];
                $pages = 0;
                while ($tokens !== [] && $apiKey && $pages < 10) {
                    $token = array_shift($tokens);
                    if (isset($seen[$token])) {
                        continue;
                    }
                    $seen[$token] = true;
                    $pages++;

                    $cont = Http::timeout(15)
                        ->withHeaders([
                            'User-Agent' => self::USER_AGENT,
                            'Accept-Language' => 'ar,en;q=0.9',
                        ])
                        ->post("https://www.youtube.com/youtubei/v1/browse?key={$apiKey}", [
                            'context' => [
                                'client' => [
                                    'clientName' => 'WEB',
                                    'clientVersion' => '2.20250101.00.00',
                                    'hl' => 'ar',
                                ],
                            ],
                            'continuation' => $token,
                        ]);

                    if (! $cont->successful()) {
                        break;
                    }

                    $json = $cont->json();
                    if (! is_array($json)) {
                        break;
                    }

                    $nextTokens = [];
                    $this->extractFromInitialData($json, $all, $nextTokens, $isShort);
                    foreach ($nextTokens as $nt) {
                        if (! isset($seen[$nt])) {
                            $tokens[] = $nt;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('YouTube channel tab fetch failed', ['tab' => $tab, 'error' => $e->getMessage()]);
            }
        }

        return $all;
    }

    /**
     * Classify a YouTube video accurately into one of Exercise::CATEGORIES.
     */
    public static function categorize(string $title, string $description = ''): string
    {
        $text = mb_strtolower($title.' '.$description, 'UTF-8');
        $t = mb_strtolower($title, 'UTF-8');

        // 1. Food calories series ("الأكلة دي محتاجة كام؟")
        if (
            (str_contains($t, '=') && preg_match('/(دقيقة|ساعة|مشي|جري|نط)/u', $t))
            || preg_match('/(كشري|حواوشي|كنافة|الكانز|شاورما|أندومي|اندومي|بشاميل|شاي بسكر|بسبوسة|الفطيرة|فطير|بيبسي|بيتزا|برجر|محشي|كريب)/u', $t)
        ) {
            return 'food';
        }

        // 2. Inside your body series ("جوه جسمك")
        if (
            str_contains($text, '#جوه_جسمك')
            || str_contains($text, 'جوه جسمك')
            || preg_match('/(ده اللي بيحصل|شوف اللي بيحصل|ده السبب|ده مش ضعف|مخك بيتخدع|راحوا فين|بيكبر هنا|مش بتحرق دهون|مش حمض اللاكتيك|بص جوّاك|جوه رجلك|الزغطة|بتطقطق صوابعك|بطنك بتصوّت|رجلك نمّلت|شوف عضلتك|الإجابة هتصدمك|😳)/u', $t)
        ) {
            return 'body';
        }

        // 3. Pain, posture, mobility & stretching ("وجع وإطالة")
        if (
            preg_match('/(وجع|بيوجعك|بتوجعك|إطالة|اطالة|مرونة|متخشّب|متخشب|كتفك مشدود|رقبتك|رسغك|كعبك|ركبتك بتتعب|تقيلة ومنفوخة|مايل لقدام|واقعة لقدام|تسخين|تريّحه|تريحه|كرشك باين أكبر|أول خطوة الصبح)/u', $t)
        ) {
            return 'pain';
        }

        // 4. Back ("الضهر")
        if (preg_match('/(الضهر|لأسفل الضهر|ضهرك|التجديف|باك إكستنشن|باك اكستنشن|عقلة|مجنص|ترابيس)/u', $t)) {
            return 'back';
        }

        // 5. Belly & core ("الكرش والبطن")
        if (preg_match('/(الكرش|كرش|البطن|لبطن|الجناب|للجناب|وسط مشدود|بلانك|كرانش|رشن تويست)/u', $t)) {
            return 'belly';
        }

        // 6. Legs & glutes ("رجل وأرداف")
        if (preg_match('/(رجل|السكوات|سكوات|الفخاد|فخاد|أرداف|ارداف|سمانة)/u', $t)) {
            return 'legs';
        }

        // 7. Upper body ("صدر وكتف ودراع")
        if (preg_match('/(صدر|ضغط|كتف|دراع|بايسبس|ترايسبس|برنامج جيم)/u', $t)) {
            return 'upper';
        }

        // 8. Cardio & fat burn ("كارديو وحرق")
        if (preg_match('/(كارديو|حرق دهون|احرق دهون|10 دقايق|١٠ دقايق|من غير نط|وانت قاعد|الوش|نط حبل|هيخسّسك)/u', $t)) {
            return 'cardio';
        }

        return 'cardio';
    }

    public function cleanTitle(string $title): string
    {
        // Remove hashtags (#shorts, #shortsfeed, etc.) and excess whitespace
        $clean = preg_replace('/#[\p{L}\p{N}_]+/u', '', $title) ?? $title;
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;

        return trim($clean, " \t\n\r\0\x0B|.-");
    }

    private function cleanDescription(string $description): ?string
    {
        if ($description === '') {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', $description) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            // Stop at standard CTA footer or hashtag block
            if (
                str_starts_with($trimmed, '👍')
                || str_starts_with($trimmed, '💬')
                || str_starts_with($trimmed, '📌')
                || str_starts_with($trimmed, '🌐')
                || str_starts_with($trimmed, '#')
            ) {
                continue;
            }
            $kept[] = $trimmed;
        }

        $out = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $kept)) ?? '');

        return $out !== '' ? mb_substr($out, 0, 2500) : null;
    }

    /**
     * @return list<string>|null
     */
    private function extractTips(string $description): ?array
    {
        if ($description === '') {
            return null;
        }

        $tips = [];
        $lines = preg_split('/\r\n|\r|\n/', $description) ?: [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (preg_match('/^(?:[1-9]️⃣|💡|⚠️)\s*(.+)$/u', $trimmed, $m)) {
                $tip = trim($m[1]);
                if ($tip !== '' && ! str_contains($tip, 'المعلومة للتوعية')) {
                    $tips[] = mb_substr($tip, 0, 195);
                }
            }
        }

        return $tips !== [] ? array_slice($tips, 0, 6) : null;
    }

    private function extractFromInitialData(array $node, array &$all, array &$tokens, bool $isShort): void
    {
        if (isset($node['continuationCommand']['token']) && is_string($node['continuationCommand']['token'])) {
            $tokens[] = $node['continuationCommand']['token'];
        }

        if (isset($node['shortsLockupViewModel']) && is_array($node['shortsLockupViewModel'])) {
            $vm = $node['shortsLockupViewModel'];
            $id = $vm['onTap']['innertubeCommand']['reelWatchEndpoint']['videoId'] ?? null;
            $title = $vm['overlayMetadata']['primaryText']['content'] ?? '';
            if (is_string($id) && $id !== '' && ! isset($all[$id])) {
                $all[$id] = [
                    'id' => $id,
                    'title' => (string) $title,
                    'url' => "https://www.youtube.com/shorts/{$id}",
                    'thumb' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg",
                    'is_short' => true,
                ];
            }
        }

        if (isset($node['lockupViewModel']) && is_array($node['lockupViewModel'])) {
            $vm = $node['lockupViewModel'];
            $id = $vm['contentId'] ?? null;
            $title = $vm['metadata']['lockupMetadataViewModel']['title']['content'] ?? '';
            if (is_string($id) && strlen($id) === 11 && ! isset($all[$id])) {
                $all[$id] = [
                    'id' => $id,
                    'title' => (string) $title,
                    'url' => "https://www.youtube.com/watch?v={$id}",
                    'thumb' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg",
                    'is_short' => false,
                ];
            }
        }

        if (isset($node['videoRenderer']) && is_array($node['videoRenderer'])) {
            $vr = $node['videoRenderer'];
            $id = $vr['videoId'] ?? null;
            $title = $vr['title']['simpleText']
                ?? implode('', array_column($vr['title']['runs'] ?? [], 'text'));
            if (is_string($id) && $id !== '' && ! isset($all[$id])) {
                $all[$id] = [
                    'id' => $id,
                    'title' => (string) $title,
                    'url' => $isShort ? "https://www.youtube.com/shorts/{$id}" : "https://www.youtube.com/watch?v={$id}",
                    'thumb' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg",
                    'is_short' => $isShort,
                ];
            }
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $this->extractFromInitialData($value, $all, $tokens, $isShort);
            }
        }
    }

    private function guessLongSeconds(string $title): int
    {
        if (preg_match('/(10|١٠)\s*دقايق/u', $title)) {
            return 600;
        }

        return 300;
    }

    private function guessLevel(string $category, string $title): ?string
    {
        if (in_array($category, ['food', 'body'], true)) {
            return null;
        }
        if (preg_match('/(مبتدئ|أسهل|اسهل|بسيط|من غير نط|وانت قاعد)/u', $title)) {
            return 'مبتدئ';
        }

        return 'مبتدئ';
    }

    private function guessMuscles(string $category, string $title): ?string
    {
        return match ($category) {
            'belly' => 'البطن والجناب',
            'legs' => 'الرجل والأرداف',
            'back' => 'الضهر',
            'upper' => 'الصدر والكتف والدراع',
            'cardio' => 'الجسم كله',
            'pain' => 'المفاصل والإطالة',
            default => null,
        };
    }

    private function guessEquipment(string $category, string $title): ?string
    {
        if (in_array($category, ['food', 'body'], true)) {
            return null;
        }
        if (preg_match('/(بالبار|جيم)/u', $title)) {
            return 'جيم';
        }

        return 'بدون أدوات';
    }
}
