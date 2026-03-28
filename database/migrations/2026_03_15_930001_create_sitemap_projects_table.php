<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('domain');
            $table->string('sitemap_url', 2048)->nullable();
            $table->string('status', 30)->default('pending');
            $table->decimal('health_score', 5, 2)->nullable();
            $table->unsignedInteger('total_urls')->default(0);
            $table->unsignedInteger('total_files')->default(0);
            $table->unsignedInteger('total_issues')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('last_analyzed_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_projects');
    }
};
