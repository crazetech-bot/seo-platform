<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_link_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('internal_link_projects')->cascadeOnDelete();
            $table->string('issue_type'); // broken_link, orphan_page, sink_page, redirect_chain, generic_anchor, over_linked, no_follow_internal, deep_page, missing_opportunity
            $table->string('severity'); // critical, warning, info
            $table->text('source_url')->nullable();
            $table->text('target_url')->nullable();
            $table->string('anchor_text', 1000)->nullable();
            $table->text('description');
            $table->text('recommendation');
            $table->string('status')->default('open'); // open, fixed, ignored
            $table->timestamps();

            $table->index('project_id');
            $table->index('severity');
            $table->index('issue_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_link_issues');
    }
};
