<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->foreignId('crawl_batch_id')->nullable()->constrained()->onDelete('set null');
            $table->string('url', 2048);
            $table->string('url_hash', 64)->index(); // SHA-256 for unique lookups
            $table->integer('http_status')->nullable();
            $table->string('content_type')->nullable();
            $table->integer('response_time_ms')->nullable(); // Time to first byte
            $table->integer('page_size_bytes')->nullable();

            // Extracted SEO elements
            $table->string('title', 1024)->nullable();
            $table->integer('title_length')->nullable();
            $table->text('meta_description')->nullable();
            $table->integer('meta_description_length')->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->string('robots_meta')->nullable(); // index,follow etc.
            $table->json('h1_tags')->nullable(); // Array of H1 text
            $table->json('h2_tags')->nullable();
            $table->json('h3_tags')->nullable();
            $table->integer('word_count')->nullable();
            $table->decimal('readability_score', 5, 2)->nullable(); // Flesch-Kincaid

            // Image analysis
            $table->integer('total_images')->default(0);
            $table->integer('images_without_alt')->default(0);
            $table->integer('images_with_empty_alt')->default(0);

            // Link analysis
            $table->integer('internal_links_count')->default(0);
            $table->integer('external_links_count')->default(0);
            $table->integer('broken_links_count')->default(0);
            $table->json('internal_links')->nullable(); // Array of {url, anchor, nofollow}
            $table->json('external_links')->nullable();

            // Schema & structured data
            $table->json('schema_types')->nullable(); // Array of schema.org types found
            $table->boolean('has_open_graph')->default(false);
            $table->boolean('has_twitter_cards')->default(false);
            $table->string('og_title', 1024)->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image', 2048)->nullable();

            // Technical
            $table->boolean('has_viewport_meta')->default(false);
            $table->string('charset')->nullable();
            $table->string('language')->nullable();
            $table->boolean('has_hreflang')->default(false);
            $table->json('hreflang_tags')->nullable();
            $table->boolean('is_https')->default(false);

            // Scores
            $table->decimal('seo_score', 5, 2)->nullable(); // 0-100
            $table->decimal('content_score', 5, 2)->nullable();
            $table->decimal('technical_score', 5, 2)->nullable();
            $table->integer('total_issues')->default(0);
            $table->integer('critical_issues')->default(0);
            $table->integer('warning_issues')->default(0);
            $table->integer('info_issues')->default(0);

            $table->timestamp('audited_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'url_hash']);
            $table->index(['project_id', 'seo_score']);
            $table->index(['project_id', 'audited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_audits');
    }
};
