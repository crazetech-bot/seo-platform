<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_audit_id')->constrained()->onDelete('cascade');
            $table->foreignId('project_id')->constrained()->onDelete('cascade');

            $table->string('issue_code', 100); // e.g., 'missing_meta_description', 'title_too_long'
            $table->enum('severity', ['critical', 'warning', 'info']);
            $table->enum('category', [
                'title',
                'meta_description',
                'headings',
                'content',
                'images',
                'links',
                'schema',
                'social',
                'technical',
                'mobile',
                'performance',
            ]);
            $table->string('title'); // Human-readable issue title
            $table->text('description'); // Detailed explanation
            $table->text('recommendation'); // How to fix
            $table->json('details')->nullable(); // Extra context (e.g., which images missing alt)
            $table->decimal('impact_score', 5, 2)->default(0); // 0-100, how much fixing this helps

            $table->enum('status', ['open', 'fixed', 'ignored', 'false_positive'])->default('open');
            $table->timestamp('fixed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'severity']);
            $table->index(['project_id', 'category']);
            $table->index(['project_id', 'issue_code']);
            $table->index(['page_audit_id', 'severity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_issues');
    }
};
