<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_creatives', function (Blueprint $table) {
            $table->unsignedBigInteger('impressions_count')->default(0)->after('weight');
            $table->unsignedBigInteger('clicks_count')->default(0)->after('impressions_count');
        });
    }

    public function down(): void
    {
        Schema::table('ad_creatives', function (Blueprint $table) {
            $table->dropColumn(['impressions_count', 'clicks_count']);
        });
    }
};
