<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('content_projects')->cascadeOnDelete();
            $table->string('url', 2048);
            $table->string('title')->nullable();
            $table->text('meta_description')->nullable();
            $table->longText('raw_content')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->decimal('readability_score', 5, 2)->nullable();
            $table->decimal('seo_score', 5, 2)->nullable();
            $table->decimal('ai_score', 5, 2)->nullable();
            $table->decimal('overall_score', 5, 2)->nullable();
            $table->timestamp('last_crawled_at')->nullable();
            $table->timestamp('last_analyzed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'overall_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_pages');
    }
};
