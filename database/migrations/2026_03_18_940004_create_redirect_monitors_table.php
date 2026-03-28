<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirect_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('redirect_project_id')->constrained()->onDelete('cascade');
            $table->string('url', 2048);
            $table->smallInteger('expected_status');
            $table->string('expected_target', 2048);
            $table->smallInteger('actual_status')->nullable();
            $table->string('actual_target', 2048)->nullable();
            $table->boolean('is_healthy')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirect_monitors');
    }
};
