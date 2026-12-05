<?php

namespace App\Console\Commands;

use App\Models\Exercise;
use App\Models\Program;
use App\Services\IndexNowService;
use App\Support\FoodsCatalog;
use App\Support\SeoCatalog;
use Illuminate\Console\Command;

class FormaIndexNow extends Command
{
    protected $signature = 'forma:indexnow {--url=https://felforma.com : Base site URL}';

    protected $description = 'Submit all public FORMA URLs to IndexNow (Bing / ChatGPT Search / Yandex)';

    public function handle(IndexNowService $indexNow): int
    {
        $base = rtrim((string) $this->option('url'), '/');
        $urls = [
            "{$base}/",
            "{$base}/programs",
            "{$base}/training",
            "{$base}/diets",
            "{$base}/library",
            "{$base}/calories",
            "{$base}/tools",
            "{$base}/calculator",
            "{$base}/pricing",
            "{$base}/about",
        ];

        foreach (array_keys(SeoCatalog::DIETS) as $slug) {
            $urls[] = "{$base}/diets/{$slug}";
        }
        foreach (array_keys(SeoCatalog::TRAININGS) as $slug) {
            $urls[] = "{$base}/training/{$slug}";
        }
        foreach (array_keys(FoodsCatalog::ITEMS) as $slug) {
            $urls[] = "{$base}/calories/{$slug}";
        }
        foreach (array_keys(FoodsCatalog::TOOLS) as $slug) {
            $urls[] = "{$base}/tools/{$slug}";
        }
        try {
            foreach (Program::where('is_active', true)->pluck('slug') as $slug) {
                $urls[] = "{$base}/programs/{$slug}";
            }
            foreach (Exercise::where('is_active', true)->pluck('slug') as $slug) {
                $urls[] = "{$base}/library/{$slug}";
            }
        } catch (\Throwable) {
            // proceed with static catalog URLs
        }

        $res = $indexNow->submit($urls);
        $this->info("IndexNow status={$res['status']} submitted={$res['count']} ok=".($res['ok'] ? 'yes' : 'no'));

        return $res['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
