<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitemap_project_id')->constrained('sitemap_projects')->onDelete('cascade');
            $table->decimal('health_score', 5, 2);
            $table->unsignedInteger('total_urls')->default(0);
            $table->unsignedInteger('total_files')->default(0);
            $table->unsignedInteger('total_issues')->default(0);
            $table->unsignedInteger('critical_issues')->default(0);
            $table->unsignedInteger('warning_issues')->default(0);
            $table->unsignedInteger('info_issues')->default(0);
            $table->unsignedInteger('urls_with_200')->default(0);
            $table->unsignedInteger('urls_with_redirect')->default(0);
            $table->unsignedInteger('urls_with_error')->default(0);
            $table->unsignedInteger('indexable_urls')->default(0);
            $table->unsignedInteger('non_indexable_urls')->default(0);
            $table->unsignedInteger('in_sitemap_and_crawl')->default(0);
            $table->unsignedInteger('in_sitemap_only')->default(0);
            $table->unsignedInteger('in_crawl_only')->default(0);
            $table->unsignedInteger('in_gsc_only')->default(0);
            $table->decimal('accessibility_score', 5, 2)->nullable();
            $table->decimal('url_quality_score', 5, 2)->nullable();
            $table->decimal('coverage_score', 5, 2)->nullable();
            $table->decimal('metadata_score', 5, 2)->nullable();
            $table->decimal('gsc_alignment_score', 5, 2)->nullable();
            $table->json('ai_analysis')->nullable();
            $table->timestamp('snapshot_at');
            $table->timestamps();

            $table->index(['sitemap_project_id', 'snapshot_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_snapshots');
    }
};
