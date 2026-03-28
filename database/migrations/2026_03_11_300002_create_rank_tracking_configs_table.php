<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rank_tracking_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('keyword_text');
            $table->string('search_engine', 20)->default('google');
            $table->string('device', 20)->default('desktop');
            $table->string('country', 5)->default('US');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'keyword_text', 'search_engine', 'device', 'country'], 'rtc_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rank_tracking_configs');
    }
};
