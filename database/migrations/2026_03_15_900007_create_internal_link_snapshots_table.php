<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_link_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('internal_link_projects')->cascadeOnDelete();
            $table->integer('total_links')->default(0);
            $table->integer('total_pages')->default(0);
            $table->integer('orphan_count')->default(0);
            $table->integer('sink_count')->default(0);
            $table->integer('broken_count')->default(0);
            $table->float('avg_depth')->default(0);
            $table->float('link_score')->default(0);
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index('project_id');
            $table->index('recorded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_link_snapshots');
    }
};
