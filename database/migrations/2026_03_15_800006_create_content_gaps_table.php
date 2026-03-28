<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_gaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('content_projects')->cascadeOnDelete();
            $table->foreignId('content_page_id')->nullable()->constrained('content_pages')->nullOnDelete();
            $table->string('missing_topic');
            $table->string('competitor_url', 2048)->nullable();
            $table->unsignedInteger('search_volume')->nullable();
            $table->decimal('priority_score', 5, 2)->default(0);
            $table->string('status', 30)->default('open');
            $table->timestamps();

            $table->index(['project_id', 'priority_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_gaps');
    }
};
