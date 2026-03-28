<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schema_generated_id')->constrained('schema_generated')->cascadeOnDelete();
            $table->string('method', 50);
            $table->string('gtm_tag_id', 100)->nullable();
            $table->longText('code_snippet')->nullable();
            $table->timestamp('deployed_at')->nullable();
            $table->unsignedInteger('deployed_by')->nullable();
            $table->timestamps();

            $table->index('schema_generated_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_deployments');
    }
};
