<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_competitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('local_seo_projects')->onDelete('cascade');
            $table->string('business_name');
            $table->string('gbp_place_id')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('category')->nullable();
            $table->decimal('avg_rating', 2, 1)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedInteger('local_pack_appearances')->default(0);
            $table->string('website_url')->nullable();
            $table->timestamp('added_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_competitors'); }
};
