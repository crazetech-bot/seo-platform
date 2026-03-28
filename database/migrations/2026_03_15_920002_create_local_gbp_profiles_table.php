<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_gbp_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('local_seo_projects')->onDelete('cascade');
            $table->string('gbp_place_id')->nullable();
            $table->string('gbp_account_id')->nullable();
            $table->string('gbp_location_id')->nullable();
            $table->string('business_name');
            $table->string('category')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('website')->nullable();
            $table->json('hours')->nullable();
            $table->json('attributes')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('photos_count')->default(0);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->decimal('avg_rating', 2, 1)->default(0);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_suspended')->default(false);
            $table->unsignedInteger('completeness_score')->default(0);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_gbp_profiles'); }
};
