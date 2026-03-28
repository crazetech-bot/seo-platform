<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitor_ads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_id')->constrained()->cascadeOnDelete();
            $table->string('ad_type', 50)->default('search');
            $table->string('headline');
            $table->text('description')->nullable();
            $table->string('display_url')->nullable();
            $table->string('destination_url', 2048)->nullable();
            $table->json('keywords')->nullable();
            $table->date('first_seen')->nullable();
            $table->date('last_seen')->nullable();
            $table->timestamps();

            $table->index(['competitor_id', 'ad_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitor_ads');
    }
};
