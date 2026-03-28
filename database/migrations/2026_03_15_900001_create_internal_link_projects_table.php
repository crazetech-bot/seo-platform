<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_link_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('domain');
            $table->string('status')->default('pending'); // pending, crawling, analyzing, complete, failed
            $table->integer('max_pages')->default(500);
            $table->integer('max_depth')->default(3);
            $table->text('exclude_patterns')->nullable();
            $table->string('error_message')->nullable();
            $table->integer('pages_crawled')->default(0);
            $table->integer('links_found')->default(0);
            $table->timestamp('last_crawled_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_link_projects');
    }
};
