<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirect_chains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('redirect_project_id')->constrained()->onDelete('cascade');
            $table->string('start_url', 2048);
            $table->json('chain_urls');
            $table->unsignedTinyInteger('chain_length');
            $table->string('final_url', 2048)->nullable();
            $table->smallInteger('final_status')->nullable();
            $table->boolean('is_loop')->default(false);
            $table->string('severity', 20)->default('warning');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirect_chains');
    }
};
