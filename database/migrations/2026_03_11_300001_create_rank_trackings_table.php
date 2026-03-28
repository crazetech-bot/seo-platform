<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rank_trackings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('keyword_id')->nullable()->constrained()->nullOnDelete();
            $table->string('keyword_text');
            $table->string('url', 2048)->nullable();
            $table->unsignedSmallInteger('position')->nullable();
            $table->unsignedSmallInteger('previous_position')->nullable();
            $table->smallInteger('position_change')->default(0);
            $table->string('search_engine', 20)->default('google');
            $table->string('device', 20)->default('desktop');
            $table->string('country', 5)->default('US');
            $table->unsignedInteger('search_volume')->nullable();
            $table->date('tracked_at');
            $table->timestamps();

            $table->index(['project_id', 'tracked_at']);
            $table->index(['project_id', 'keyword_text', 'tracked_at']);
            $table->index(['keyword_id', 'tracked_at']);
            $table->unique(['project_id', 'keyword_text', 'search_engine', 'device', 'country', 'tracked_at'], 'rank_trackings_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rank_trackings');
    }
};
