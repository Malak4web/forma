<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->index()->after('video_url');
            $table->string('youtube_id', 20)->nullable()->unique()->after('source');
            $table->timestamp('published_at')->nullable()->index()->after('youtube_id');
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropUnique(['youtube_id']);
            $table->dropIndex(['source']);
            $table->dropIndex(['published_at']);
            $table->dropColumn(['source', 'youtube_id', 'published_at']);
        });
    }
};
