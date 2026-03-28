<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_audit_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('local_seo_projects')->onDelete('cascade');
            $table->string('issue_type', 50);
            $table->string('severity', 20)->default('info');
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('recommendation')->nullable();
            $table->string('status', 20)->default('open');
            $table->string('affected_entity')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_audit_issues'); }
};
