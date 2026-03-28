<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirect_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('redirect_project_id')->constrained()->onDelete('cascade');
            $table->string('source_url', 2048);
            $table->string('target_url', 2048);
            $table->smallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->smallInteger('http_status')->nullable();
            $table->string('final_url', 2048)->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->string('source', 30)->default('manual');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('redirect_project_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirect_rules');
    }
};
