<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_gbp_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gbp_profile_id')->constrained('local_gbp_profiles')->onDelete('cascade');
            $table->string('review_id')->nullable();
            $table->string('reviewer_name');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->text('owner_reply')->nullable();
            $table->timestamp('reply_date')->nullable();
            $table->timestamp('review_date')->nullable();
            $table->string('sentiment', 20)->nullable();
            $table->json('keywords')->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_gbp_reviews'); }
};
