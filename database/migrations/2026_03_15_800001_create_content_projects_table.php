<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('domain');
            $table->text('target_audience')->nullable();
            $table->string('brand_voice', 50)->default('professional');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_projects');
    }
};
