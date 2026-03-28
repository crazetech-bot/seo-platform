<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --- page_audits: add new columns ---
        Schema::table('page_audits', function (Blueprint $table) {
            $table->string('content_hash', 64)->nullable()->after('page_size_bytes');
            $table->json('redirect_chain')->nullable()->after('content_hash');
            $table->unsignedTinyInteger('redirect_count')->default(0)->after('redirect_chain');
            $table->json('response_headers')->nullable()->after('redirect_count');
            $table->boolean('is_indexable')->default(true)->after('response_headers');
            $table->decimal('ai_readiness_score', 5, 2)->nullable()->after('technical_score');

            $table->index(['project_id', 'content_hash']);
        });

        // --- crawl_batches: add health score + AI readiness avg ---
        Schema::table('crawl_batches', function (Blueprint $table) {
            $table->decimal('health_score', 5, 2)->nullable()->after('total_issues');
            $table->decimal('avg_ai_readiness_score', 5, 2)->nullable()->after('health_score');
        });

        // --- seo_issues: change category enum to string, add crawl_batch_id + url ---
        Schema::table('seo_issues', function (Blueprint $table) {
            $table->foreignId('crawl_batch_id')->nullable()->after('project_id')
                  ->constrained('crawl_batches')->nullOnDelete();
            $table->string('url', 2048)->nullable()->after('crawl_batch_id');

            $table->index(['crawl_batch_id', 'severity']);
        });

        // Change category from enum to string(50) for extensibility
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE seo_issues MODIFY COLUMN category VARCHAR(50) NOT NULL");
    }

    public function down(): void
    {
        Schema::table('page_audits', function (Blueprint $table) {
            $table->dropIndex(['project_id', 'content_hash']);
            $table->dropColumn([
                'content_hash', 'redirect_chain', 'redirect_count',
                'response_headers', 'is_indexable', 'ai_readiness_score',
            ]);
        });

        Schema::table('crawl_batches', function (Blueprint $table) {
            $table->dropColumn(['health_score', 'avg_ai_readiness_score']);
        });

        Schema::table('seo_issues', function (Blueprint $table) {
            $table->dropForeign(['crawl_batch_id']);
            $table->dropIndex(['crawl_batch_id', 'severity']);
            $table->dropColumn(['crawl_batch_id', 'url']);
        });

        // Revert category back to enum
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE seo_issues MODIFY COLUMN category ENUM('title','meta_description','headings','content','images','links','schema','social','technical','mobile','performance') NOT NULL");
    }
};
