<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirect_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('domain');
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('total_rules')->default(0);
            $table->unsignedInteger('total_chains')->default(0);
            $table->unsignedInteger('total_issues')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('last_analyzed_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirect_projects');
    }
};
