<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_link_graph', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('internal_link_projects')->cascadeOnDelete();
            $table->text('node_url');
            $table->string('node_title', 500)->nullable();
            $table->string('node_type')->default('cluster'); // homepage, pillar, cluster, orphan, sink
            $table->float('x_position')->default(50);
            $table->float('y_position')->default(50);
            $table->float('authority_score')->default(0);
            $table->integer('inbound_count')->default(0);
            $table->integer('outbound_count')->default(0);
            $table->timestamps();

            $table->index('project_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_link_graph');
    }
};
