<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('sessions')->default(0);
            $table->unsignedInteger('users')->default(0);
            $table->unsignedInteger('new_users')->default(0);
            $table->unsignedInteger('page_views')->default(0);
            $table->decimal('bounce_rate', 5, 2)->nullable();
            $table->decimal('avg_session_duration', 8, 2)->nullable();
            $table->unsignedInteger('conversions')->default(0);
            $table->timestamps();

            $table->unique(['project_id', 'date']);
        });

        Schema::create('analytics_top_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('page_path', 500);
            $table->string('page_title', 500)->nullable();
            $table->unsignedInteger('sessions')->default(0);
            $table->unsignedInteger('page_views')->default(0);
            $table->decimal('avg_time_on_page', 8, 2)->nullable();
            $table->timestamps();

            $table->index(['project_id', 'date']);
        });

        Schema::create('analytics_traffic_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('source', 255);
            $table->string('medium', 255)->nullable();
            $table->unsignedInteger('sessions')->default(0);
            $table->unsignedInteger('users')->default(0);
            $table->unsignedInteger('conversions')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_traffic_sources');
        Schema::dropIfExists('analytics_top_pages');
        Schema::dropIfExists('analytics_data');
    }
};
