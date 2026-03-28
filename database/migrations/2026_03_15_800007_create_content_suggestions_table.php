<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_page_id')->constrained('content_pages')->cascadeOnDelete();
            $table->string('suggestion_type', 50);
            $table->text('original_text')->nullable();
            $table->text('suggested_text')->nullable();
            $table->text('reason')->nullable();
            $table->decimal('impact_score', 5, 2)->default(0);
            $table->string('status', 30)->default('pending');
            $table->timestamps();

            $table->index(['content_page_id', 'suggestion_type']);
            $table->index(['content_page_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_suggestions');
    }
};
