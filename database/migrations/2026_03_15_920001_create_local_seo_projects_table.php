<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_seo_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('business_name');
            $table->string('primary_category')->nullable();
            $table->string('website_url')->nullable();
            $table->string('primary_phone')->nullable();
            $table->string('primary_address')->nullable();
            $table->string('primary_city')->nullable();
            $table->string('primary_state')->nullable();
            $table->string('primary_zip', 20)->nullable();
            $table->string('primary_country', 5)->default('US');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('error_message')->nullable();
            $table->unsignedInteger('local_seo_score')->nullable();
            $table->timestamp('last_audited_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_seo_projects'); }
};
