<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_gsc_comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitemap_project_id')->constrained('sitemap_projects')->onDelete('cascade');
            $table->string('url', 2048);
            $table->string('url_hash', 64);
            $table->boolean('in_sitemap')->default(false);
            $table->boolean('in_crawl')->default(false);
            $table->boolean('in_gsc')->default(false);
            $table->unsignedInteger('gsc_clicks')->default(0);
            $table->unsignedInteger('gsc_impressions')->default(0);
            $table->decimal('gsc_position', 5, 2)->nullable();
            $table->string('classification', 30)->default('missing_all');
            $table->timestamps();

            $table->unique(['sitemap_project_id', 'url_hash']);
            $table->index(['sitemap_project_id', 'classification']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_gsc_comparisons');
    }
};
