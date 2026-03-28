<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detection_id')->constrained('schema_detections')->cascadeOnDelete();
            $table->string('rule');
            $table->string('status', 20); // pass/fail/warning
            $table->text('message');
            $table->string('field_path')->nullable();
            $table->text('expected')->nullable();
            $table->text('actual')->nullable();
            $table->timestamps();

            $table->index('detection_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_validations');
    }
};
