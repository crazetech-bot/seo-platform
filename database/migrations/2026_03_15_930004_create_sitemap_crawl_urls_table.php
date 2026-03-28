<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_crawl_urls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitemap_project_id')->constrained('sitemap_projects')->onDelete('cascade');
            $table->foreignId('sitemap_url_id')->nullable()->constrained('sitemap_urls')->onDelete('cascade');
            $table->string('url', 2048);
            $table->string('url_hash', 64);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->boolean('is_indexable')->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->boolean('has_canonical_mismatch')->default(false);
            $table->boolean('is_https')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->string('content_type', 100)->nullable();
            $table->string('robots_meta', 255)->nullable();
            $table->boolean('is_blocked_by_robots')->default(false);
            $table->boolean('is_soft_404')->default(false);
            $table->string('redirect_target', 2048)->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['sitemap_project_id', 'url_hash']);
            $table->index(['sitemap_project_id', 'http_status']);
            $table->index(['sitemap_project_id', 'is_indexable']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_crawl_urls');
    }
};
