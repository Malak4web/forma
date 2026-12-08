<?php

namespace App\Console\Commands;

use App\Services\IndexNowService;
use App\Services\YouTubeSyncService;
use Illuminate\Console\Command;

class FormaSyncYouTube extends Command
{
    protected $signature = 'forma:sync-youtube
        {--full : Pull the entire channel history (Shorts + Long videos), not just the latest RSS feed}';

    protected $description = 'Sync videos from FORMA YouTube channel (@forma22) into the exercises library.';

    public function handle(YouTubeSyncService $sync, IndexNowService $indexNow): int
    {
        $full = (bool) $this->option('full');
        $this->info($full ? 'Syncing full YouTube channel (@forma22)...' : 'Syncing latest YouTube videos via RSS...');

        $stats = $sync->sync($full);

        $this->info("Done: fetched={$stats['fetched']}, created={$stats['created']}, updated={$stats['updated']}, skipped={$stats['skipped']}.");

        $newSlugs = $stats['created_slugs'] ?? [];
        if ($newSlugs !== [] && app()->isProduction()) {
            $base = rtrim((string) config('app.url', 'https://felforma.com'), '/');
            $urls = array_merge(
                ["{$base}/library", "{$base}/"],
                array_map(fn (string $s) => "{$base}/library/{$s}", $newSlugs)
            );
            try {
                $res = $indexNow->submit($urls);
                $this->info('IndexNow: '.($res['ok'] ? "submitted {$res['count']} URLs" : "HTTP {$res['status']}"));
            } catch (\Throwable $e) {
                $this->warn('IndexNow skipped: '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
