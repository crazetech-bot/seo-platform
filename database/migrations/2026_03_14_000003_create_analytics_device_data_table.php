<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_device_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('device_category', 50); // desktop, mobile, tablet
            $table->unsignedInteger('sessions')->default(0);
            $table->unsignedInteger('users')->default(0);
            $table->unsignedInteger('new_users')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'date']);
        });

        // Enhance top pages with additional GA4 metrics
        Schema::table('analytics_top_pages', function (Blueprint $table) {
            $table->unsignedInteger('active_users')->default(0)->after('page_views');
            $table->unsignedInteger('event_count')->default(0)->after('active_users');
            $table->decimal('bounce_rate', 5, 2)->nullable()->after('event_count');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_device_data');
        Schema::table('analytics_top_pages', function (Blueprint $table) {
            $table->dropColumn(['active_users', 'event_count', 'bounce_rate']);
        });
    }
};
