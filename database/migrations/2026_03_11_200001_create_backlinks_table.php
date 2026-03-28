<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backlinks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('source_url', 2048);
            $table->string('source_domain');
            $table->string('target_url', 2048);
            $table->text('anchor_text')->nullable();
            $table->string('link_type')->default('dofollow'); // dofollow, nofollow, ugc, sponsored
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('domain_authority')->nullable();
            $table->unsignedTinyInteger('page_authority')->nullable();
            $table->unsignedTinyInteger('spam_score')->nullable();
            $table->string('status')->default('active'); // active, lost, broken
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'source_domain']);
            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'is_active']);
            $table->index(['project_id', 'first_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backlinks');
    }
};
