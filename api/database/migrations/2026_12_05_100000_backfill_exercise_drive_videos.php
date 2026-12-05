<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DRIVE_VIDEOS = [
        'squat' => 'https://drive.google.com/file/d/1rF4kXOaF1E1weuBrO7M0yzev8gMFCmXR/view',
        'bridge' => 'https://drive.google.com/file/d/1gHfyPO3GRMYx7OfeHyGCM_IW607ibsQF/view',
        'wallsit' => 'https://drive.google.com/file/d/1HXtUy1mT5iGfq5rKKiqJ_4AgiJjYEru2/view',
        'jacks' => 'https://drive.google.com/file/d/1cJjqM3YlXkpmo1AVPl1CHragdKiwZvGM/view',
    ];

    public function up(): void
    {
        foreach (self::DRIVE_VIDEOS as $slug => $url) {
            DB::table('exercises')
                ->where('slug', $slug)
                ->where(fn ($q) => $q->whereNull('video_url')->orWhere('video_url', ''))
                ->update(['video_url' => $url]);
        }
    }

    public function down(): void
    {
        foreach (self::DRIVE_VIDEOS as $slug => $url) {
            DB::table('exercises')
                ->where('slug', $slug)
                ->where('video_url', $url)
                ->update(['video_url' => null]);
        }
    }
};
