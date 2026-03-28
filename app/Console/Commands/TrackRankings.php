<?php

namespace App\Console\Commands;

use App\Jobs\TrackKeywordRankingsJob;
use App\Models\Project;
use Illuminate\Console\Command;

class TrackRankings extends Command
{
    protected $signature = 'app:track-rankings
                            {--project= : Specific project ID to track}';

    protected $description = 'Dispatch rank tracking jobs for all active projects';

    public function handle(): int
    {
        $query = Project::active();

        if ($projectId = $this->option('project')) {
            $query->where('id', $projectId);
        }

        $projects = $query->get();

        if ($projects->isEmpty()) {
            $this->warn('No active projects found.');
            return self::SUCCESS;
        }

        foreach ($projects as $project) {
            $configCount = $project->rankTrackingConfigs()->where('is_active', true)->count();

            if ($configCount === 0) {
                $this->line("Skipping {$project->name} — no active tracking configs");
                continue;
            }

            TrackKeywordRankingsJob::dispatch($project->id);
            $this->info("Dispatched rank tracking for {$project->name} ({$configCount} keywords)");
        }

        return self::SUCCESS;
    }
}
