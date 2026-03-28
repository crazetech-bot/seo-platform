<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_rich_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('schema_projects')->cascadeOnDelete();
            $table->text('page_url');
            $table->string('schema_type', 100);
            $table->string('rich_result_type', 100);
            $table->boolean('is_eligible')->default(false);
            $table->json('eligibility_reasons')->nullable();
            $table->json('preview_data')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index('project_id');
            $table->index('rich_result_type');
            $table->index('is_eligible');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_rich_results');
    }
};
