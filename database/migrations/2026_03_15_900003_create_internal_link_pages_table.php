<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_link_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('internal_link_projects')->cascadeOnDelete();
            $table->text('url');
            $table->string('title', 500)->nullable();
            $table->integer('inbound_links_count')->default(0);
            $table->integer('outbound_links_count')->default(0);
            $table->integer('unique_inbound_count')->default(0);
            $table->integer('unique_outbound_count')->default(0);
            $table->boolean('is_orphan')->default(false);
            $table->boolean('is_sink')->default(false);
            $table->float('page_authority_score')->default(0);
            $table->integer('depth_from_homepage')->default(0);
            $table->integer('word_count')->default(0);
            $table->integer('http_status')->default(200);
            $table->timestamp('last_crawled_at')->nullable();
            $table->timestamps();

            $table->index('project_id');
            $table->index('is_orphan');
            $table->index('is_sink');
            $table->index('depth_from_homepage');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_link_pages');
    }
};
