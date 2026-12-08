<?php

use App\Models\Exercise;
use App\Support\DriveExerciseCatalog;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Attach real @forma22 YouTube URLs to the 14 original homepage exercises that lacked videos.
        foreach (DriveExerciseCatalog::HOMEPAGE_YOUTUBE_IDS as $slug => $ytId) {
            $exercise = Exercise::withTrashed()->where('slug', $slug)->first();
            if (! $exercise) {
                continue;
            }
            $updates = [];
            if (empty($exercise->video_url)) {
                $updates['video_url'] = "https://www.youtube.com/shorts/{$ytId}";
            }
            if (empty($exercise->youtube_id) && ! Exercise::withTrashed()->where('youtube_id', $ytId)->exists()) {
                $updates['youtube_id'] = $ytId;
            }
            if (($exercise->source ?? 'manual') === 'manual') {
                $updates['source'] = 'youtube';
            }
            if ($updates !== []) {
                $exercise->update($updates);
            }
        }

        // 2. Seed/update all 59 Google Drive exercise videos into the library.
        $baseSort = max(20, (int) Exercise::withTrashed()->max('sort') + 1);
        foreach (DriveExerciseCatalog::all() as $i => $item) {
            $existing = Exercise::withTrashed()->where('slug', $item['slug'])->first();
            if ($existing) {
                $updates = [];
                if (empty($existing->video_url)) {
                    $updates['video_url'] = $item['video_url'];
                }
                if (($existing->source ?? 'manual') === 'manual') {
                    $updates['source'] = 'drive';
                }
                if (empty($existing->equipment) && ! empty($item['equipment'])) {
                    $updates['equipment'] = $item['equipment'];
                }
                if ($updates !== []) {
                    $existing->update($updates);
                }

                continue;
            }

            Exercise::create([
                'slug' => $item['slug'],
                'title' => $item['title'],
                'hook' => $item['hook'],
                'category' => $item['category'],
                'seconds' => $item['seconds'],
                'sets' => 3,
                'work_seconds' => 40,
                'rest_seconds' => 20,
                'level' => $item['level'],
                'muscles' => $item['muscles'],
                'equipment' => $item['equipment'],
                'tips' => $item['tips'],
                'thumb' => $item['thumb'],
                'video_url' => $item['video_url'],
                'source' => 'drive',
                'is_home' => $item['is_home'],
                'is_active' => true,
                'sort' => $baseSort + $i,
            ]);
        }
    }

    public function down(): void
    {
        // Keep data safe; soft-delete only newly added Drive exercises (never touch the original 4).
        $originalSlugs = ['squat', 'bridge', 'wallsit', 'jacks'];
        $driveSlugs = array_values(array_diff(
            array_column(DriveExerciseCatalog::all(), 'slug'),
            $originalSlugs
        ));
        Exercise::whereIn('slug', $driveSlugs)->where('source', 'drive')->delete();
    }
};
