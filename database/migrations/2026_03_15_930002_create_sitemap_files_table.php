<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitemap_project_id')->constrained('sitemap_projects')->onDelete('cascade');
            $table->string('url', 2048);
            $table->string('type', 20)->default('urlset');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('discovery_method', 30)->default('manual');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('url_count')->default(0);
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamp('last_modified')->nullable();
            $table->boolean('is_valid')->default(true);
            $table->text('error_message')->nullable();
            $table->json('parse_errors')->nullable();
            $table->string('content_type', 100)->nullable();
            $table->boolean('is_compressed')->default(false);
            $table->string('encoding', 20)->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('sitemap_files')->onDelete('cascade');
            $table->index(['sitemap_project_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_files');
    }
};
