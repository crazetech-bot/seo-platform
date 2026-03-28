<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Extend existing keywords table ──
        Schema::table('keywords', function (Blueprint $table) {
            $table->unsignedInteger('search_volume')->nullable()->after('keyword');
            $table->decimal('difficulty_score', 5, 2)->nullable()->after('search_volume');
            $table->decimal('cpc', 8, 2)->nullable()->after('difficulty_score');
            $table->string('competition', 20)->nullable()->after('cpc');
            $table->string('intent_type', 30)->nullable()->after('competition');
            $table->json('serp_features')->nullable()->after('intent_type');
            $table->string('confidence_level', 10)->default('high')->after('serp_features');
        });

        // ── Keyword opportunities ──
        Schema::create('keyword_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('keyword_id')->constrained()->cascadeOnDelete();
            $table->decimal('opportunity_score', 5, 2)->default(0);
            $table->unsignedInteger('traffic_potential')->default(0);
            $table->decimal('difficulty', 5, 2)->nullable();
            $table->string('intent', 30)->nullable();
            $table->string('status', 30)->default('pending');
            $table->string('tier', 30)->default('skip');
            $table->text('notes')->nullable();
            $table->json('ai_recommendation')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'keyword_id']);
            $table->index(['project_id', 'tier']);
            $table->index(['project_id', 'opportunity_score']);
        });

        // ── Topic clusters ──
        Schema::create('keyword_topic_clusters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('pillar_keyword');
            $table->json('cluster_keywords')->nullable();
            $table->unsignedInteger('total_volume')->default(0);
            $table->decimal('avg_difficulty', 5, 2)->nullable();
            $table->unsignedInteger('traffic_forecast')->default(0);
            $table->json('linking_structure')->nullable();
            $table->json('ai_response')->nullable();
            $table->timestamps();

            $table->index('project_id');
        });

        // ── AI response cache ──
        Schema::create('ai_keyword_cache', function (Blueprint $table) {
            $table->id();
            $table->string('cache_key', 128)->unique();
            $table->string('type', 50);
            $table->json('response');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['type', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_keyword_cache');
        Schema::dropIfExists('keyword_topic_clusters');
        Schema::dropIfExists('keyword_opportunities');

        Schema::table('keywords', function (Blueprint $table) {
            $table->dropColumn([
                'search_volume', 'difficulty_score', 'cpc',
                'competition', 'intent_type', 'serp_features', 'confidence_level',
            ]);
        });
    }
};
