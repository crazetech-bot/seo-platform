<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('local_seo_projects')->onDelete('cascade');
            $table->string('keyword');
            $table->string('location_modifier')->nullable();
            $table->unsignedInteger('search_volume')->nullable();
            $table->boolean('local_pack_present')->default(false);
            $table->unsignedTinyInteger('local_pack_position')->nullable();
            $table->unsignedSmallInteger('organic_position')->nullable();
            $table->string('our_url')->nullable();
            $table->string('competitor_name')->nullable();
            $table->string('competitor_url')->nullable();
            $table->string('intent_type', 30)->default('local');
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_keywords'); }
};
