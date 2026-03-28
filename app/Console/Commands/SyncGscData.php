<?php

namespace App\Console\Commands;

use App\Jobs\SyncSearchPerformanceJob;
use App\Models\Project;
use Illuminate\Console\Command;

class SyncGscData extends Command
{
    protected $signature = 'seo:sync-gsc
                            {--project= : Specific project ID to sync}
                            {--days=28 : Number of days to fetch}';

    protected $description = 'Sync Google Search Console data for active projects';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $startDate = now()->subDays($days)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');

        $query = Project::active()->whereNotNull('gsc_property');

        if ($projectId = $this->option('project')) {
            $query->where('id', $projectId);
        }

        $projects = $query->get();

        if ($projects->isEmpty()) {
            $this->warn('No active projects with GSC properties found.');
            return self::SUCCESS;
        }

        foreach ($projects as $project) {
            // Check if user has Google token
            if (!$project->user->googleToken) {
                $this->warn("Skipping {$project->name} — user has no Google token.");
                continue;
            }

            $this->info("Dispatching sync for: {$project->name} ({$startDate} to {$endDate})");
            SyncSearchPerformanceJob::dispatch($project, $startDate, $endDate);
        }

        $this->info("Dispatched {$projects->count()} sync jobs.");
        return self::SUCCESS;
    }
}
