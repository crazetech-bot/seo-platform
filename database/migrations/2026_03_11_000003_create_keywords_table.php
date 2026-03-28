<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('keyword');
            $table->string('page_url')->nullable(); // landing page from GSC
            $table->decimal('avg_position', 6, 2)->nullable();
            $table->integer('total_clicks')->default(0);
            $table->integer('total_impressions')->default(0);
            $table->decimal('avg_ctr', 6, 4)->nullable(); // 0.0000 to 1.0000
            $table->enum('status', ['discovered', 'selected', 'targeted', 'ignored'])->default('discovered');
            $table->integer('priority_score')->nullable(); // calculated score 0-100
            $table->string('topic_cluster')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'keyword']);
            $table->index(['project_id', 'avg_position']);
            $table->index(['project_id', 'priority_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};
