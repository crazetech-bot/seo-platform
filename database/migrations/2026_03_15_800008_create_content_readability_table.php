<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_readability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_page_id')->constrained('content_pages')->cascadeOnDelete();
            $table->decimal('flesch_score', 5, 2)->nullable();
            $table->decimal('flesch_kincaid_grade', 5, 2)->nullable();
            $table->decimal('avg_sentence_length', 5, 2)->nullable();
            $table->decimal('avg_word_length', 5, 2)->nullable();
            $table->unsignedInteger('passive_voice_count')->default(0);
            $table->unsignedInteger('complex_words_count')->default(0);
            $table->unsignedInteger('paragraph_count')->default(0);
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamps();

            $table->index('content_page_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_readability');
    }
};
