<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_rank_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('local_seo_projects')->onDelete('cascade');
            $table->string('keyword');
            $table->unsignedTinyInteger('pack_position')->nullable();
            $table->unsignedSmallInteger('organic_position')->nullable();
            $table->json('pack_competitors')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_rank_snapshots'); }
};
