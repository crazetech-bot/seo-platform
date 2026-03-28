<?php

namespace App\Jobs\LocalSeo;

use App\Models\LocalRankSnapshot;
use App\Models\LocalSeoProject;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class WeeklyLocalSnapshotJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 600;

    public function handle(): void
    {
        $projects = LocalSeoProject::where('status', 'completed')->get();

        foreach ($projects as $project) {
            try {
                $keywords = $project->keywords()->get();

                foreach ($keywords as $keyword) {
                    LocalRankSnapshot::create([
                        'project_id' => $project->id,
                        'keyword' => $keyword->keyword,
                        'pack_position' => $keyword->local_pack_position,
                        'organic_position' => $keyword->organic_position,
                        'pack_competitors' => null,
                        'recorded_at' => now(),
                    ]);
                }

                // Re-run audit
                RunLocalAuditJob::dispatch($project);
            } catch (\Throwable $e) {
                Log::error('Weekly local snapshot failed', [
                    'project' => $project->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
