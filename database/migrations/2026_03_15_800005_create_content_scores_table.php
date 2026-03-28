<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_page_id')->constrained('content_pages')->cascadeOnDelete();
            $table->string('score_type', 50);
            $table->decimal('score', 5, 2)->default(0);
            $table->json('issues')->nullable();
            $table->json('suggestions')->nullable();
            $table->timestamp('scored_at')->nullable();
            $table->timestamps();

            $table->index(['content_page_id', 'score_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_scores');
    }
};
