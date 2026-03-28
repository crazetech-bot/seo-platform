<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_citations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('local_seo_projects')->onDelete('cascade');
            $table->string('directory_name');
            $table->string('directory_url')->nullable();
            $table->string('listing_url')->nullable();
            $table->string('business_name')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('website')->nullable();
            $table->string('category')->nullable();
            $table->string('nap_status', 20)->default('missing');
            $table->json('issues')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_citations'); }
};
