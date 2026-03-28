<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_competitor_rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_id')->constrained('local_competitors')->onDelete('cascade');
            $table->foreignId('keyword_id')->constrained('local_keywords')->onDelete('cascade');
            $table->unsignedTinyInteger('pack_position')->nullable();
            $table->unsignedSmallInteger('organic_position')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_competitor_rankings'); }
};
