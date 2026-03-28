<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_brief_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brief_id')->constrained('content_briefs')->cascadeOnDelete();
            $table->string('section_type', 30);
            $table->string('heading');
            $table->json('talking_points')->nullable();
            $table->unsignedInteger('word_count_target')->default(0);
            $table->json('keywords_to_include')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_brief_sections');
    }
};
