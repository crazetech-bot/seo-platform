<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitemap_project_id')->constrained('sitemap_projects')->onDelete('cascade');
            $table->foreignId('sitemap_file_id')->nullable()->constrained('sitemap_files')->onDelete('cascade');
            $table->foreignId('sitemap_url_id')->nullable()->constrained('sitemap_urls')->onDelete('cascade');
            $table->string('issue_type', 50);
            $table->string('severity', 20)->default('warning');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('affected_url', 2048)->nullable();
            $table->text('recommendation')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index(['sitemap_project_id', 'severity', 'status']);
            $table->index(['sitemap_project_id', 'issue_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_issues');
    }
};
