<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_keyword_rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keyword_id')->constrained('local_keywords')->onDelete('cascade');
            $table->unsignedSmallInteger('position')->nullable();
            $table->string('url')->nullable();
            $table->unsignedTinyInteger('pack_position')->nullable();
            $table->boolean('pack_present')->default(false);
            $table->boolean('featured_snippet')->default(false);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('local_keyword_rankings'); }
};
