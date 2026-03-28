<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Google\Service\SearchConsole;
use Google\Service\SearchConsole\SearchAnalyticsQueryRequest;

class SearchConsoleService
{
    private GoogleAuthService $authService;

    public function __construct(GoogleAuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Get a SearchConsole service instance for a user.
     */
    private function getService(User $user): SearchConsole
    {
        $client = $this->authService->getClientForUser($user);
        return new SearchConsole($client);
    }

    /**
     * List all GSC properties the user has access to.
     */
    public function listProperties(User $user): array
    {
        $service = $this->getService($user);
        $sites = $service->sites->listSites();

        $properties = [];
        foreach ($sites->getSiteEntry() as $site) {
            $properties[] = [
                'site_url' => $site->getSiteUrl(),
                'permission_level' => $site->getPermissionLevel(),
            ];
        }

        return $properties;
    }

    /**
     * Fetch search performance data from GSC.
     *
     * @param User $user
     * @param Project $project
     * @param string $startDate  Format: Y-m-d
     * @param string $endDate    Format: Y-m-d
     * @param int $rowLimit      Max rows (GSC limit: 25000)
     * @param int $startRow      Pagination offset
     * @return array
     */
    public function fetchSearchPerformance(
        User $user,
        Project $project,
        string $startDate,
        string $endDate,
        int $rowLimit = 25000,
        int $startRow = 0
    ): array {
        $service = $this->getService($user);

        $request = new SearchAnalyticsQueryRequest();
        $request->setStartDate($startDate);
        $request->setEndDate($endDate);
        $request->setDimensions(['query', 'page', 'country', 'device', 'date']);
        $request->setRowLimit($rowLimit);
        $request->setStartRow($startRow);
        $request->setType('web');

        $response = $service->searchanalytics->query(
            $project->gsc_property,
            $request
        );

        $rows = [];
        foreach ($response->getRows() ?? [] as $row) {
            $keys = $row->getKeys();
            $rows[] = [
                'query' => $keys[0],
                'page' => $keys[1],
                'country' => $keys[2],
                'device' => $keys[3],
                'date' => $keys[4],
                'clicks' => $row->getClicks(),
                'impressions' => $row->getImpressions(),
                'ctr' => round($row->getCtr(), 4),
                'position' => round($row->getPosition(), 2),
            ];
        }

        return [
            'rows' => $rows,
            'total_rows' => count($rows),
            'has_more' => count($rows) === $rowLimit,
        ];
    }

    /**
     * Fetch all search performance data with automatic pagination.
     * GSC limits to 25,000 rows per request.
     */
    public function fetchAllSearchPerformance(
        User $user,
        Project $project,
        string $startDate,
        string $endDate
    ): array {
        $allRows = [];
        $startRow = 0;
        $rowLimit = 25000;

        do {
            $result = $this->fetchSearchPerformance(
                $user, $project, $startDate, $endDate, $rowLimit, $startRow
            );

            $allRows = array_merge($allRows, $result['rows']);
            $startRow += $rowLimit;

            // Small delay to respect API rate limits
            if ($result['has_more']) {
                usleep(200000); // 200ms
            }
        } while ($result['has_more']);

        return $allRows;
    }

    /**
     * Lightweight fetch with only query+page dimensions (much less data).
     */
    public function fetchSearchPerformanceLight(
        User $user,
        Project $project,
        string $startDate,
        string $endDate,
        int $rowLimit = 1000,
        int $startRow = 0
    ): array {
        $service = $this->getService($user);

        $request = new SearchAnalyticsQueryRequest();
        $request->setStartDate($startDate);
        $request->setEndDate($endDate);
        $request->setDimensions(['query']);
        $request->setRowLimit($rowLimit);
        $request->setStartRow($startRow);
        $request->setType('web');

        $response = $service->searchanalytics->query(
            $project->gsc_property,
            $request
        );

        $rows = [];
        foreach ($response->getRows() ?? [] as $row) {
            $rows[] = [
                'query' => $row->getKeys()[0],
                'clicks' => $row->getClicks(),
                'impressions' => $row->getImpressions(),
                'ctr' => round($row->getCtr(), 4),
                'position' => round($row->getPosition(), 2),
            ];
        }

        return [
            'rows' => $rows,
            'total_rows' => count($rows),
            'has_more' => count($rows) === $rowLimit,
        ];
    }

    /**
     * Fetch top queries for a quick overview (no pagination, limited dimensions).
     */
    public function fetchTopQueries(
        User $user,
        Project $project,
        string $startDate,
        string $endDate,
        int $limit = 100
    ): array {
        $service = $this->getService($user);

        $request = new SearchAnalyticsQueryRequest();
        $request->setStartDate($startDate);
        $request->setEndDate($endDate);
        $request->setDimensions(['query']);
        $request->setRowLimit($limit);
        $request->setType('web');

        $response = $service->searchanalytics->query(
            $project->gsc_property,
            $request
        );

        $rows = [];
        foreach ($response->getRows() ?? [] as $row) {
            $rows[] = [
                'query' => $row->getKeys()[0],
                'clicks' => $row->getClicks(),
                'impressions' => $row->getImpressions(),
                'ctr' => round($row->getCtr(), 4),
                'position' => round($row->getPosition(), 2),
            ];
        }

        return $rows;
    }

    /**
     * Fetch aggregate totals (no dimensions) — returns true clicks/impressions/ctr/position.
     * This matches the GSC dashboard headline numbers exactly.
     */
    public function fetchAggregateTotals(
        User $user,
        Project $project,
        string $startDate,
        string $endDate
    ): array {
        $service = $this->getService($user);

        $request = new SearchAnalyticsQueryRequest();
        $request->setStartDate($startDate);
        $request->setEndDate($endDate);
        $request->setType('web');
        // No dimensions = aggregate totals

        $response = $service->searchanalytics->query(
            $project->gsc_property,
            $request
        );

        $rows = $response->getRows() ?? [];
        if (empty($rows)) {
            return [
                'clicks' => 0,
                'impressions' => 0,
                'ctr' => 0,
                'position' => 0,
            ];
        }

        $row = $rows[0];
        return [
            'clicks' => $row->getClicks(),
            'impressions' => $row->getImpressions(),
            'ctr' => round($row->getCtr(), 4),
            'position' => round($row->getPosition(), 2),
        ];
    }

    /**
     * Fetch data by a single dimension (date, query, page, country, device).
     * Single-dimension queries return much more accurate totals than multi-dimension.
     */
    public function fetchByDimension(
        User $user,
        Project $project,
        string $startDate,
        string $endDate,
        string $dimension,
        int $rowLimit = 25000,
        int $startRow = 0
    ): array {
        $service = $this->getService($user);

        $request = new SearchAnalyticsQueryRequest();
        $request->setStartDate($startDate);
        $request->setEndDate($endDate);
        $request->setDimensions([$dimension]);
        $request->setRowLimit($rowLimit);
        $request->setStartRow($startRow);
        $request->setType('web');

        $response = $service->searchanalytics->query(
            $project->gsc_property,
            $request
        );

        $rows = [];
        foreach ($response->getRows() ?? [] as $row) {
            $rows[] = [
                'dimension' => $row->getKeys()[0],
                'clicks' => $row->getClicks(),
                'impressions' => $row->getImpressions(),
                'ctr' => round($row->getCtr(), 4),
                'position' => round($row->getPosition(), 2),
            ];
        }

        return [
            'rows' => $rows,
            'total_rows' => count($rows),
            'has_more' => count($rows) === $rowLimit,
        ];
    }

    /**
     * Fetch ALL rows for a single dimension with automatic pagination.
     */
    public function fetchAllByDimension(
        User $user,
        Project $project,
        string $startDate,
        string $endDate,
        string $dimension
    ): array {
        $allRows = [];
        $startRow = 0;
        $rowLimit = 25000;

        do {
            $result = $this->fetchByDimension(
                $user, $project, $startDate, $endDate, $dimension, $rowLimit, $startRow
            );

            $allRows = array_merge($allRows, $result['rows']);
            $startRow += $rowLimit;

            if ($result['has_more']) {
                usleep(200000);
            }
        } while ($result['has_more']);

        return $allRows;
    }

    /**
     * List sitemaps for a property.
     */
    public function listSitemaps(User $user, Project $project): array
    {
        return $this->listSitemapsByProperty($user, $project->gsc_property);
    }

    /**
     * List sitemaps for a GSC property URL string (e.g. "https://example.com/").
     */
    public function listSitemapsByProperty(User $user, string $gscProperty): array
    {
        $service = $this->getService($user);
        $response = $service->sitemaps->listSitemaps($gscProperty);

        $sitemaps = [];
        foreach ($response->getSitemap() ?? [] as $sitemap) {
            $sitemaps[] = [
                'path' => $sitemap->getPath(),
                'last_submitted' => $sitemap->getLastSubmitted(),
                'is_pending' => $sitemap->getIsPending(),
                'last_downloaded' => $sitemap->getLastDownloaded(),
                'warnings' => $sitemap->getWarnings(),
                'errors' => $sitemap->getErrors(),
            ];
        }

        return $sitemaps;
    }

    /**
     * Fetch search performance by GSC property string with custom dimensions.
     */
    public function fetchSearchPerformanceByProperty(
        User $user,
        string $gscProperty,
        string $startDate,
        string $endDate,
        array $dimensions = ['query', 'page'],
        int $rowLimit = 25000,
        int $startRow = 0
    ): array {
        $service = $this->getService($user);

        $request = new SearchAnalyticsQueryRequest();
        $request->setStartDate($startDate);
        $request->setEndDate($endDate);
        $request->setDimensions($dimensions);
        $request->setRowLimit($rowLimit);
        $request->setStartRow($startRow);
        $request->setType('web');

        $response = $service->searchanalytics->query($gscProperty, $request);

        $rows = [];
        foreach ($response->getRows() ?? [] as $row) {
            $keys = $row->getKeys();
            $entry = [
                'clicks' => $row->getClicks(),
                'impressions' => $row->getImpressions(),
                'ctr' => round($row->getCtr(), 4),
                'position' => round($row->getPosition(), 2),
            ];
            foreach ($dimensions as $i => $dim) {
                $entry[$dim] = $keys[$i] ?? '';
            }
            $rows[] = $entry;
        }

        return [
            'rows' => $rows,
            'total_rows' => count($rows),
            'has_more' => count($rows) === $rowLimit,
        ];
    }

    /**
     * Fetch ALL search performance by property string with auto-pagination.
     */
    public function fetchAllSearchPerformanceByProperty(
        User $user,
        string $gscProperty,
        string $startDate,
        string $endDate,
        array $dimensions = ['page']
    ): array {
        $allRows = [];
        $startRow = 0;
        $rowLimit = 25000;

        do {
            $result = $this->fetchSearchPerformanceByProperty(
                $user, $gscProperty, $startDate, $endDate, $dimensions, $rowLimit, $startRow
            );

            $allRows = array_merge($allRows, $result['rows']);
            $startRow += $rowLimit;

            if ($result['has_more']) {
                usleep(200000);
            }
        } while ($result['has_more']);

        return $allRows;
    }
}
