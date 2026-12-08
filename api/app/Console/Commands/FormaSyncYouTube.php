<?php

namespace App\Console\Commands;

use App\Services\YouTubeSyncService;
use Illuminate\Console\Command;

class FormaSyncYouTube extends Command
{
    protected $signature = 'forma:sync-youtube
        {--full : Pull the entire channel history (Shorts + Long videos), not just the latest RSS feed}';

    protected $description = 'Sync videos from FORMA YouTube channel (@forma22) into the exercises library.';

    public function handle(YouTubeSyncService $sync): int
    {
        $full = (bool) $this->option('full');
        $this->info($full ? 'Syncing full YouTube channel (@forma22)...' : 'Syncing latest YouTube videos via RSS...');

        $stats = $sync->sync($full);

        $this->info("Done: fetched={$stats['fetched']}, created={$stats['created']}, updated={$stats['updated']}, skipped={$stats['skipped']}.");

        return self::SUCCESS;
    }
}
