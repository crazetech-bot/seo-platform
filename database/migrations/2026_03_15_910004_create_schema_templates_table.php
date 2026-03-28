<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('schema_projects')->cascadeOnDelete();
            $table->string('name');
            $table->string('schema_type', 100);
            $table->json('template_json');
            $table->text('description')->nullable();
            $table->json('variables')->nullable();
            $table->boolean('is_global')->default(false);
            $table->integer('usage_count')->default(0);
            $table->timestamps();

            $table->index('schema_type');
            $table->index('is_global');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_templates');
    }
};
