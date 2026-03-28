<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('internal_link_projects')->cascadeOnDelete();
            $table->text('source_url');
            $table->text('target_url');
            $table->string('anchor_text', 1000)->nullable();
            $table->string('anchor_type')->default('text'); // text, image, button, nav, footer, sidebar
            $table->boolean('is_follow')->default(true);
            $table->boolean('is_broken')->default(false);
            $table->integer('http_status')->nullable();
            $table->string('link_position')->default('content'); // header, nav, content, sidebar, footer
            $table->string('source_page_title', 500)->nullable();
            $table->string('target_page_title', 500)->nullable();
            $table->timestamp('discovered_at')->nullable();
            $table->timestamps();

            $table->index('project_id');
            $table->index('is_broken');
            $table->index('is_follow');
            $table->index('link_position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_links');
    }
};
