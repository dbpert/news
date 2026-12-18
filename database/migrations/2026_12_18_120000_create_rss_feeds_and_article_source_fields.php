<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rss_feeds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url', 500);
            $table->boolean('is_enabled')->default(true);
            $table->foreignId('default_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->timestamp('last_fetched_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('rss_feed_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rss_feed_id')->constrained('rss_feeds')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->unique(['rss_feed_id', 'category_id']);
        });

        Schema::create('rss_ingest_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rss_feed_id')->constrained('rss_feeds')->cascadeOnDelete();
            $table->timestamp('fetched_at');
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('skipped_dupes')->default(0);
            $table->unsignedInteger('skipped_unmapped')->default(0);
            $table->timestamps();
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->string('origin', 20)->default('editorial')->after('author_id');
            $table->string('source_url', 500)->nullable()->unique()->after('origin');
            $table->string('source_name')->nullable()->after('source_url');
            $table->string('external_id', 500)->nullable()->after('source_name');
            $table->foreignId('rss_feed_id')->nullable()->after('external_id')->constrained('rss_feeds')->nullOnDelete();
            $table->string('hero_image_url', 500)->nullable()->after('hero_image_path');
            $table->string('title_dedupe_key', 280)->nullable()->after('title');
            $table->index(['title_dedupe_key', 'published_at']);
            $table->unique(['rss_feed_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropUnique(['rss_feed_id', 'external_id']);
            $table->dropIndex(['title_dedupe_key', 'published_at']);
            $table->dropConstrainedForeignId('rss_feed_id');
            $table->dropColumn([
                'origin',
                'source_url',
                'source_name',
                'external_id',
                'hero_image_url',
                'title_dedupe_key',
            ]);
        });

        Schema::dropIfExists('rss_ingest_logs');
        Schema::dropIfExists('rss_feed_category');
        Schema::dropIfExists('rss_feeds');
    }
};
