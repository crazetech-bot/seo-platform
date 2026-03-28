<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('schema_projects')->cascadeOnDelete();
            $table->text('page_url')->nullable();
            $table->string('issue_type', 100);
            $table->string('severity', 20);
            $table->string('schema_type', 100)->nullable();
            $table->text('description');
            $table->text('recommendation');
            $table->string('affected_field')->nullable();
            $table->string('status')->default('open'); // open/fixed/ignored
            $table->timestamps();

            $table->index('project_id');
            $table->index('severity');
            $table->index('issue_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_issues');
    }
};
