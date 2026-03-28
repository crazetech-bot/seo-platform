<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cannibalization_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cannibalization_project_id')->constrained()->cascadeOnDelete();
            $table->string('keyword', 500);
            $table->unsignedTinyInteger('url_count')->default(0);
            $table->unsignedInteger('total_clicks')->default(0);
            $table->unsignedInteger('total_impressions')->default(0);
            $table->decimal('avg_position', 5, 2)->nullable();
            $table->string('severity', 20)->default('low');
            $table->text('ai_recommendation')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index('cannibalization_project_id');
            $table->index('severity');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cannibalization_groups');
    }
};
