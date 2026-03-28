<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crawl_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['pending', 'running', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->enum('crawl_type', ['full', 'single_page', 'sitemap'])->default('full');

            // Configuration
            $table->integer('max_pages')->default(100);
            $table->integer('max_depth')->default(5);
            $table->boolean('respect_robots_txt')->default(true);
            $table->integer('delay_ms')->default(1000); // Polite crawl delay

            // Progress
            $table->integer('pages_discovered')->default(0);
            $table->integer('pages_crawled')->default(0);
            $table->integer('pages_failed')->default(0);

            // Summary scores (calculated after completion)
            $table->decimal('avg_seo_score', 5, 2)->nullable();
            $table->decimal('avg_content_score', 5, 2)->nullable();
            $table->decimal('avg_technical_score', 5, 2)->nullable();
            $table->integer('total_issues')->default(0);

            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crawl_batches');
    }
};
