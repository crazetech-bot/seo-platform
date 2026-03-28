<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cannibalization_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 255);
            $table->string('domain', 255);
            $table->string('gsc_property', 255)->nullable();
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('total_groups')->default(0);
            $table->unsignedInteger('total_affected_urls')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('last_analyzed_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cannibalization_projects');
    }
};
