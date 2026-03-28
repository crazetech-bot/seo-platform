<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_detections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('schema_projects')->cascadeOnDelete();
            $table->text('page_url');
            $table->string('page_title', 500)->nullable();
            $table->string('schema_type', 100);
            $table->longText('raw_json');
            $table->boolean('is_valid')->default(false);
            $table->json('validation_errors')->nullable();
            $table->boolean('rich_result_eligible')->default(false);
            $table->timestamp('detected_at')->nullable();
            $table->timestamps();

            $table->index('project_id');
            $table->index('schema_type');
            $table->index('is_valid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_detections');
    }
};
