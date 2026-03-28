<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_nap_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('local_seo_projects')->onDelete('cascade');
            $table->foreignId('citation_id')->nullable()->constrained('local_citations')->onDelete('cascade');
            $table->string('field_type', 30);
            $table->string('our_value')->nullable();
            $table->string('found_value')->nullable();
            $table->string('directory_name');
            $table->string('severity', 20)->default('warning');
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_nap_issues'); }
};
