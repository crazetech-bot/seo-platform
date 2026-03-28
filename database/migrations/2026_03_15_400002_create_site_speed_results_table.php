<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_speed_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('url', 2048);
            $table->string('url_hash', 64); // SHA-256 for indexing
            $table->string('strategy', 10)->default('mobile'); // mobile or desktop

            // Lighthouse scores
            $table->unsignedTinyInteger('performance_score')->nullable();

            // Core Web Vitals (in milliseconds, CLS is unitless)
            $table->float('lcp')->nullable();   // Largest Contentful Paint (ms)
            $table->float('inp')->nullable();   // Interaction to Next Paint (ms)
            $table->float('cls')->nullable();   // Cumulative Layout Shift (unitless)
            $table->float('fcp')->nullable();   // First Contentful Paint (ms)
            $table->float('si')->nullable();    // Speed Index (ms)
            $table->float('ttfb')->nullable();  // Time to First Byte (ms)
            $table->float('tbt')->nullable();   // Total Blocking Time (ms)

            // Structured data
            $table->json('opportunities')->nullable();  // Optimization opportunities
            $table->json('diagnostics')->nullable();    // Diagnostic info

            // Full Lighthouse response (gzcompress'd)
            $table->mediumText('lighthouse_json')->nullable();

            $table->timestamp('tested_at');
            $table->timestamps();

            // Performance indexes
            $table->index(['project_id', 'tested_at']);
            $table->index(['project_id', 'url_hash', 'strategy', 'tested_at'], 'ssr_page_history_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_speed_results');
    }
};
