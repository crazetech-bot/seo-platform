<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rank Tracking — run daily at 6:00 AM
Schedule::command('app:track-rankings')->dailyAt('06:00')->withoutOverlapping();

// SEO Reports — check for due scheduled reports daily at 8:00 AM
Schedule::job(new \App\Jobs\Report\SendScheduledReportJob)->dailyAt('08:00')->withoutOverlapping();
