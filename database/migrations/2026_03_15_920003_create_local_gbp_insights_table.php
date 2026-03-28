<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_gbp_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gbp_profile_id')->constrained('local_gbp_profiles')->onDelete('cascade');
            $table->date('date');
            $table->unsignedInteger('views_search')->default(0);
            $table->unsignedInteger('views_maps')->default(0);
            $table->unsignedInteger('clicks_website')->default(0);
            $table->unsignedInteger('clicks_directions')->default(0);
            $table->unsignedInteger('clicks_phone')->default(0);
            $table->unsignedInteger('photo_views')->default(0);
            $table->unsignedInteger('photo_count')->default(0);
            $table->unsignedInteger('searches_direct')->default(0);
            $table->unsignedInteger('searches_discovery')->default(0);
            $table->unsignedInteger('searches_branded')->default(0);
            $table->timestamps();
            $table->unique(['gbp_profile_id', 'date']);
        });
    }
    public function down(): void { Schema::dropIfExists('local_gbp_insights'); }
};
