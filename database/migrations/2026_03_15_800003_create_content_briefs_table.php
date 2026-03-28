<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_briefs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('content_projects')->cascadeOnDelete();
            $table->string('keyword');
            $table->string('target_url', 2048)->nullable();
            $table->string('content_type', 50)->default('blog');
            $table->unsignedInteger('target_word_count')->nullable();
            $table->json('brief_data')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_briefs');
    }
};
