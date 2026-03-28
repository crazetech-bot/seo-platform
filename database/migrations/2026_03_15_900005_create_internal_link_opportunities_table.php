<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_link_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('internal_link_projects')->cascadeOnDelete();
            $table->text('source_url');
            $table->text('target_url');
            $table->string('suggested_anchor', 500)->nullable();
            $table->text('reason')->nullable();
            $table->integer('relevance_score')->default(0);
            $table->string('traffic_impact')->default('medium'); // high, medium, low
            $table->string('status')->default('pending'); // pending, accepted, dismissed
            $table->timestamps();

            $table->index('project_id');
            $table->index('relevance_score');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_link_opportunities');
    }
};
