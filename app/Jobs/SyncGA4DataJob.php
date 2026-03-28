<?php

namespace App\Jobs;

use App\Models\AnalyticsData;
use App\Models\AnalyticsDeviceData;
use App\Models\AnalyticsTopPage;
use App\Models\AnalyticsTrafficSource;
use App\Models\Project;
use App\Models\SyncLog;
use App\Services\GA4AnalyticsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncGA4DataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 600;

    public function __construct(
        private Project $project,
        private string $startDate,
        private string $endDate
    ) {}

    public function handle(GA4AnalyticsService $ga4Service): void
    {
        $user = $this->project->user;
        $propertyId = $this->project->ga_property_id;

        if (!$propertyId) {
            Log::warning("GA4 sync skipped — no property ID for project {$this->project->id}");
            return;
        }

        $syncLog = SyncLog::create([
            'project_id' => $this->project->id,
            'type' => 'ga4',
            'date_from' => $this->startDate,
            'date_to' => $this->endDate,
        ]);

        $syncLog->markRunning();

        try {
            Log::info("Syncing GA4 data for project {$this->project->id}", [
                'property_id' => $propertyId,
                'start_date' => $this->startDate,
                'end_date' => $this->endDate,
            ]);

            // Fetch daily traffic data
            $trafficRows = $ga4Service->fetchTrafficData(
                $user, $propertyId, $this->startDate, $this->endDate
            );

            $storedCount = 0;
            foreach ($trafficRows as $row) {
                AnalyticsData::updateOrCreate(
                    [
                        'project_id' => $this->project->id,
                        'date' => $row['date'],
                    ],
                    [
                        'sessions' => (int) ($row['sessions'] ?? 0),
                        'users' => (int) ($row['users'] ?? 0),
                        'new_users' => (int) ($row['new_users'] ?? 0),
                        'page_views' => (int) ($row['page_views'] ?? 0),
                        'bounce_rate' => round($row['bounce_rate'] ?? 0, 2),
                        'avg_session_duration' => round($row['avg_session_duration'] ?? 0, 2),
                        'conversions' => (int) ($row['conversions'] ?? 0),
                    ]
                );
                $storedCount++;
            }

            // Fetch top pages
            usleep(200000); // 200ms delay
            $topPages = $ga4Service->fetchTopPages(
                $user, $propertyId, $this->startDate, $this->endDate
            );

            // Clear old top pages for this date range, then insert fresh
            AnalyticsTopPage::where('project_id', $this->project->id)
                ->whereBetween('date', [$this->startDate, $this->endDate])
                ->delete();

            foreach ($topPages as $page) {
                AnalyticsTopPage::create([
                    'project_id' => $this->project->id,
                    'date' => $this->endDate,
                    'page_path' => substr($page['page_path'] ?? '/', 0, 500),
                    'page_title' => substr($page['page_title'] ?? '', 0, 500) ?: null,
                    'sessions' => (int) ($page['sessions'] ?? 0),
                    'page_views' => (int) ($page['page_views'] ?? 0),
                    'active_users' => (int) ($page['active_users'] ?? 0),
                    'event_count' => (int) ($page['event_count'] ?? 0),
                    'bounce_rate' => isset($page['bounce_rate']) ? round($page['bounce_rate'], 2) : null,
                    'avg_time_on_page' => round($page['avg_time_on_page'] ?? 0, 2),
                ]);
            }

            // Fetch traffic sources
            usleep(200000);
            $sources = $ga4Service->fetchTrafficSources(
                $user, $propertyId, $this->startDate, $this->endDate
            );

            AnalyticsTrafficSource::where('project_id', $this->project->id)
                ->whereBetween('date', [$this->startDate, $this->endDate])
                ->delete();

            foreach ($sources as $src) {
                AnalyticsTrafficSource::create([
                    'project_id' => $this->project->id,
                    'date' => $this->endDate,
                    'source' => $src['source'] ?? '(direct)',
                    'medium' => $src['medium'] ?? '(none)',
                    'sessions' => (int) ($src['sessions'] ?? 0),
                    'users' => (int) ($src['users'] ?? 0),
                    'conversions' => (int) ($src['conversions'] ?? 0),
                ]);
            }

            // Fetch device data
            usleep(200000);
            $devices = $ga4Service->fetchDeviceData(
                $user, $propertyId, $this->startDate, $this->endDate
            );

            AnalyticsDeviceData::where('project_id', $this->project->id)
                ->whereBetween('date', [$this->startDate, $this->endDate])
                ->delete();

            foreach ($devices as $device) {
                AnalyticsDeviceData::create([
                    'project_id' => $this->project->id,
                    'date' => $this->endDate,
                    'device_category' => $device['device'] ?? 'unknown',
                    'sessions' => (int) ($device['sessions'] ?? 0),
                    'users' => (int) ($device['users'] ?? 0),
                    'new_users' => (int) ($device['new_users'] ?? 0),
                ]);
            }

            $totalStored = $storedCount + count($topPages) + count($sources) + count($devices);
            $totalFetched = count($trafficRows) + count($topPages) + count($sources) + count($devices);

            $syncLog->markCompleted(fetched: $totalFetched, stored: $totalStored);

            Log::info("GA4 sync completed for project {$this->project->id}", [
                'traffic_rows' => count($trafficRows),
                'top_pages' => count($topPages),
                'traffic_sources' => count($sources),
                'devices' => count($devices),
            ]);

        } catch (\Throwable $e) {
            $syncLog->markFailed($e->getMessage());
            Log::error("GA4 sync failed for project {$this->project->id}", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function tags(): array
    {
        return [
            'ga4-sync',
            'project:' . $this->project->id,
        ];
    }
}
