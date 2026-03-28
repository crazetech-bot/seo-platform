<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cannibalization_urls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cannibalization_group_id')->constrained()->cascadeOnDelete();
            $table->string('url', 2048);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->decimal('avg_position', 5, 2)->nullable();
            $table->decimal('ctr', 5, 4)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index('cannibalization_group_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cannibalization_urls');
    }
};
