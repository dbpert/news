<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_most_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('most_read_article_id')->constrained('articles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['article_id', 'most_read_article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_most_reads');
    }
};
