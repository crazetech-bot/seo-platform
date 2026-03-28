<?php

namespace App\Services;

use App\Models\User;
use Google\Service\AnalyticsData;
use Google\Service\AnalyticsData\DateRange;
use Google\Service\AnalyticsData\Dimension;
use Google\Service\AnalyticsData\Metric;
use Google\Service\AnalyticsData\RunReportRequest;
use Google\Service\AnalyticsData\RunReportResponse;
use Google\Service\GoogleAnalyticsAdmin;

class GA4AnalyticsService
{
    private GoogleAuthService $authService;

    public function __construct(GoogleAuthService $authService)
    {
        $this->authService = $authService;
    }

    private function getDataService(User $user): AnalyticsData
    {
        $client = $this->authService->getClientForUser($user);
        return new AnalyticsData($client);
    }

    private function getAdminService(User $user): GoogleAnalyticsAdmin
    {
        $client = $this->authService->getClientForUser($user);
        return new GoogleAnalyticsAdmin($client);
    }

    /**
     * List GA4 properties the user has access to.
     */
    public function listProperties(User $user): array
    {
        $admin = $this->getAdminService($user);
        $response = $admin->accountSummaries->listAccountSummaries(['pageSize' => 200]);

        $properties = [];
        foreach ($response->getAccountSummaries() ?? [] as $account) {
            foreach ($account->getPropertySummaries() ?? [] as $prop) {
                // property name is like "properties/123456789"
                $propertyId = str_replace('properties/', '', $prop->getProperty());
                $properties[] = [
                    'property_id' => $propertyId,
                    'display_name' => $prop->getDisplayName(),
                    'account_name' => $account->getDisplayName(),
                ];
            }
        }

        return $properties;
    }

    /**
     * Fetch daily traffic data (sessions, users, pageviews, bounce rate, avg session duration).
     */
    public function fetchTrafficData(User $user, string $propertyId, string $startDate, string $endDate): array
    {
        $service = $this->getDataService($user);

        $request = new RunReportRequest();
        $request->setDateRanges([
            new DateRange(['startDate' => $startDate, 'endDate' => $endDate]),
        ]);
        $request->setDimensions([
            new Dimension(['name' => 'date']),
        ]);
        $request->setMetrics([
            new Metric(['name' => 'sessions']),
            new Metric(['name' => 'totalUsers']),
            new Metric(['name' => 'newUsers']),
            new Metric(['name' => 'screenPageViews']),
            new Metric(['name' => 'bounceRate']),
            new Metric(['name' => 'averageSessionDuration']),
            new Metric(['name' => 'conversions']),
        ]);

        $response = $service->properties->runReport("properties/{$propertyId}", $request);

        return $this->parseRows($response, ['date'], [
            'sessions', 'users', 'new_users', 'page_views',
            'bounce_rate', 'avg_session_duration', 'conversions',
        ]);
    }

    /**
     * Fetch top pages with full GA4 metrics (views, active users, event count, bounce rate).
     */
    public function fetchTopPages(User $user, string $propertyId, string $startDate, string $endDate, int $limit = 50): array
    {
        $service = $this->getDataService($user);

        $request = new RunReportRequest();
        $request->setDateRanges([
            new DateRange(['startDate' => $startDate, 'endDate' => $endDate]),
        ]);
        $request->setDimensions([
            new Dimension(['name' => 'pagePath']),
            new Dimension(['name' => 'pageTitle']),
        ]);
        $request->setMetrics([
            new Metric(['name' => 'sessions']),
            new Metric(['name' => 'screenPageViews']),
            new Metric(['name' => 'activeUsers']),
            new Metric(['name' => 'eventCount']),
            new Metric(['name' => 'bounceRate']),
            new Metric(['name' => 'averageSessionDuration']),
        ]);
        $request->setLimit($limit);

        $response = $service->properties->runReport("properties/{$propertyId}", $request);

        return $this->parseRows($response, ['page_path', 'page_title'], [
            'sessions', 'page_views', 'active_users', 'event_count',
            'bounce_rate', 'avg_time_on_page',
        ]);
    }

    /**
     * Fetch traffic sources (source/medium).
     */
    public function fetchTrafficSources(User $user, string $propertyId, string $startDate, string $endDate): array
    {
        $service = $this->getDataService($user);

        $request = new RunReportRequest();
        $request->setDateRanges([
            new DateRange(['startDate' => $startDate, 'endDate' => $endDate]),
        ]);
        $request->setDimensions([
            new Dimension(['name' => 'sessionSource']),
            new Dimension(['name' => 'sessionMedium']),
        ]);
        $request->setMetrics([
            new Metric(['name' => 'sessions']),
            new Metric(['name' => 'totalUsers']),
            new Metric(['name' => 'conversions']),
        ]);
        $request->setLimit(20);

        $response = $service->properties->runReport("properties/{$propertyId}", $request);

        return $this->parseRows($response, ['source', 'medium'], [
            'sessions', 'users', 'conversions',
        ]);
    }

    /**
     * Fetch sessions by country.
     */
    public function fetchCountryData(User $user, string $propertyId, string $startDate, string $endDate): array
    {
        $service = $this->getDataService($user);

        $request = new RunReportRequest();
        $request->setDateRanges([
            new DateRange(['startDate' => $startDate, 'endDate' => $endDate]),
        ]);
        $request->setDimensions([
            new Dimension(['name' => 'country']),
        ]);
        $request->setMetrics([
            new Metric(['name' => 'sessions']),
            new Metric(['name' => 'totalUsers']),
        ]);
        $request->setLimit(20);

        $response = $service->properties->runReport("properties/{$propertyId}", $request);

        return $this->parseRows($response, ['country'], ['sessions', 'users']);
    }

    /**
     * Fetch sessions by device category.
     */
    public function fetchDeviceData(User $user, string $propertyId, string $startDate, string $endDate): array
    {
        $service = $this->getDataService($user);

        $request = new RunReportRequest();
        $request->setDateRanges([
            new DateRange(['startDate' => $startDate, 'endDate' => $endDate]),
        ]);
        $request->setDimensions([
            new Dimension(['name' => 'deviceCategory']),
        ]);
        $request->setMetrics([
            new Metric(['name' => 'sessions']),
            new Metric(['name' => 'totalUsers']),
            new Metric(['name' => 'newUsers']),
        ]);

        $response = $service->properties->runReport("properties/{$propertyId}", $request);

        return $this->parseRows($response, ['device'], ['sessions', 'users', 'new_users']);
    }

    /**
     * Fetch overall summary (active users, event count, engagement time) — no dimension.
     */
    public function fetchSummaryTotals(User $user, string $propertyId, string $startDate, string $endDate): array
    {
        $service = $this->getDataService($user);

        $request = new RunReportRequest();
        $request->setDateRanges([
            new DateRange(['startDate' => $startDate, 'endDate' => $endDate]),
        ]);
        $request->setMetrics([
            new Metric(['name' => 'activeUsers']),
            new Metric(['name' => 'newUsers']),
            new Metric(['name' => 'userEngagementDuration']),
            new Metric(['name' => 'eventCount']),
            new Metric(['name' => 'screenPageViews']),
            new Metric(['name' => 'sessions']),
            new Metric(['name' => 'conversions']),
        ]);

        $response = $service->properties->runReport("properties/{$propertyId}", $request);

        $rows = $this->parseRows($response, [], [
            'active_users', 'new_users', 'engagement_duration',
            'event_count', 'page_views', 'sessions', 'conversions',
        ]);

        if (empty($rows)) {
            return [
                'active_users' => 0, 'new_users' => 0,
                'avg_engagement_time' => 0, 'event_count' => 0,
                'page_views' => 0, 'sessions' => 0, 'conversions' => 0,
            ];
        }

        $row = $rows[0];
        $activeUsers = (int) ($row['active_users'] ?? 0);
        $engagementDuration = (float) ($row['engagement_duration'] ?? 0);

        return [
            'active_users' => $activeUsers,
            'new_users' => (int) ($row['new_users'] ?? 0),
            'avg_engagement_time' => $activeUsers > 0 ? round($engagementDuration / $activeUsers) : 0,
            'event_count' => (int) ($row['event_count'] ?? 0),
            'page_views' => (int) ($row['page_views'] ?? 0),
            'sessions' => (int) ($row['sessions'] ?? 0),
            'conversions' => (int) ($row['conversions'] ?? 0),
        ];
    }

    /**
     * Fetch daily new vs returning users for chart.
     */
    public function fetchNewVsReturning(User $user, string $propertyId, string $startDate, string $endDate): array
    {
        $service = $this->getDataService($user);

        $request = new RunReportRequest();
        $request->setDateRanges([
            new DateRange(['startDate' => $startDate, 'endDate' => $endDate]),
        ]);
        $request->setDimensions([
            new Dimension(['name' => 'newVsReturning']),
        ]);
        $request->setMetrics([
            new Metric(['name' => 'activeUsers']),
        ]);

        $response = $service->properties->runReport("properties/{$propertyId}", $request);

        return $this->parseRows($response, ['type'], ['active_users']);
    }

    /**
     * Parse RunReportResponse rows into a clean array.
     */
    private function parseRows(RunReportResponse $response, array $dimensionKeys, array $metricKeys): array
    {
        $rows = [];
        foreach ($response->getRows() ?? [] as $row) {
            $entry = [];
            foreach ($row->getDimensionValues() as $i => $dim) {
                $key = $dimensionKeys[$i] ?? "dim_{$i}";
                $value = $dim->getValue();
                // Convert GA4 date format (YYYYMMDD) to Y-m-d
                if ($key === 'date' && strlen($value) === 8) {
                    $value = substr($value, 0, 4) . '-' . substr($value, 4, 2) . '-' . substr($value, 6, 2);
                }
                $entry[$key] = $value;
            }
            foreach ($row->getMetricValues() as $i => $metric) {
                $key = $metricKeys[$i] ?? "metric_{$i}";
                $entry[$key] = is_numeric($metric->getValue()) ? (float) $metric->getValue() : $metric->getValue();
            }
            $rows[] = $entry;
        }

        return $rows;
    }
}
