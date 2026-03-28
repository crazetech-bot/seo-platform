<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_generated', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('schema_projects')->cascadeOnDelete();
            $table->text('page_url');
            $table->string('page_title', 500)->nullable();
            $table->string('schema_type', 100);
            $table->json('generated_json');
            $table->string('status')->default('draft'); // draft/ready/deployed/archived
            $table->string('deployment_method', 50)->nullable();
            $table->timestamps();

            $table->index('project_id');
            $table->index('status');
            $table->index('schema_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_generated');
    }
};
