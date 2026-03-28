<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitor_traffic', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_id')->constrained()->cascadeOnDelete();
            $table->string('country_code', 5);
            $table->string('country_name');
            $table->string('continent', 30)->nullable();
            $table->decimal('traffic_share', 6, 3)->default(0);
            $table->unsignedInteger('estimated_visits')->default(0);
            $table->json('trend')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['competitor_id', 'country_code']);
        });

        Schema::create('competitor_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_id')->constrained()->cascadeOnDelete();
            $table->string('keyword');
            $table->unsignedSmallInteger('position')->nullable();
            $table->unsignedInteger('search_volume')->nullable();
            $table->decimal('keyword_difficulty', 5, 2)->nullable();
            $table->decimal('cpc', 8, 2)->nullable();
            $table->string('intent_type', 30)->nullable();
            $table->string('url', 2048)->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['competitor_id', 'keyword']);
            $table->index(['competitor_id', 'position']);
        });

        Schema::create('competitor_keyword_gaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('competitor_projects')->cascadeOnDelete();
            $table->string('keyword');
            $table->unsignedSmallInteger('they_rank')->nullable();
            $table->unsignedSmallInteger('we_rank')->nullable();
            $table->unsignedInteger('volume')->nullable();
            $table->decimal('difficulty', 5, 2)->nullable();
            $table->decimal('opportunity_score', 5, 2)->default(0);
            $table->timestamps();

            $table->index(['project_id', 'opportunity_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitor_keyword_gaps');
        Schema::dropIfExists('competitor_keywords');
        Schema::dropIfExists('competitor_traffic');
    }
};
