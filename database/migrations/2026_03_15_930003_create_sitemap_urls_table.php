<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_urls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitemap_project_id')->constrained('sitemap_projects')->onDelete('cascade');
            $table->foreignId('sitemap_file_id')->constrained('sitemap_files')->onDelete('cascade');
            $table->string('url', 2048);
            $table->string('url_hash', 64);
            $table->timestamp('lastmod')->nullable();
            $table->string('changefreq', 20)->nullable();
            $table->decimal('priority', 3, 2)->nullable();
            $table->boolean('lastmod_valid')->nullable();
            $table->unsignedSmallInteger('image_count')->default(0);
            $table->unsignedSmallInteger('video_count')->default(0);
            $table->string('news_title')->nullable();
            $table->timestamp('news_publication_date')->nullable();
            $table->timestamps();

            $table->unique(['sitemap_project_id', 'url_hash']);
            $table->index('sitemap_file_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_urls');
    }
};
