<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitor_serp_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_id')->constrained()->cascadeOnDelete();
            $table->string('keyword');
            $table->string('feature_type', 50);
            $table->string('url', 2048)->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['competitor_id', 'feature_type']);
            $table->index(['competitor_id', 'keyword']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitor_serp_features');
    }
};
