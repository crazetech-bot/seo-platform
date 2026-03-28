<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backlink_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('total_backlinks')->default(0);
            $table->unsignedInteger('dofollow_count')->default(0);
            $table->unsignedInteger('nofollow_count')->default(0);
            $table->unsignedInteger('referring_domains')->default(0);
            $table->unsignedInteger('new_backlinks')->default(0);
            $table->unsignedInteger('lost_backlinks')->default(0);
            $table->decimal('avg_domain_authority', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backlink_snapshots');
    }
};
