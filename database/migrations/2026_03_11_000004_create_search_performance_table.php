<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daily snapshots from GSC — the raw data behind keyword analysis
        Schema::create('search_performance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('keyword_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('query'); // search query
            $table->string('page')->nullable(); // landing page URL
            $table->string('country', 3)->nullable(); // ISO 3166-1 alpha-3 country code
            $table->string('device')->nullable(); // DESKTOP, MOBILE, TABLET
            $table->integer('clicks')->default(0);
            $table->integer('impressions')->default(0);
            $table->decimal('ctr', 6, 4)->default(0);
            $table->decimal('position', 6, 2)->default(0);
            $table->timestamps();

            $table->index(['project_id', 'date']);
            $table->index(['project_id', 'query']);
            $table->index(['keyword_id', 'date']);
        });

        // Add unique index with prefix lengths for MySQL compatibility
        \Illuminate\Support\Facades\DB::statement(
            'CREATE UNIQUE INDEX sp_unique_entry ON search_performance (project_id, `date`, query(191), page(191), country, device)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('search_performance');
    }
};
