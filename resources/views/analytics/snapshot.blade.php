@extends('layouts.app')

@section('title', 'Reports Snapshot — ' . $project->name)

@push('styles')
<style>
    .ga-card { background: white; border-radius: 8px; border: 1px solid #dadce0; }
    .ga-header { color: #202124; font-size: 22px; font-weight: 400; font-family: 'Google Sans', 'Inter', sans-serif; }
    .ga-metric-value { font-size: 28px; font-weight: 400; color: #202124; font-family: 'Google Sans', 'Inter', sans-serif; }
    .ga-metric-label { font-size: 12px; color: #5f6368; font-weight: 500; text-transform: none; letter-spacing: 0; }
    .ga-table th { font-size: 11px; font-weight: 600; color: #1a73e8; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px dashed #1a73e8; padding: 8px 16px; }
    .ga-table td { font-size: 13px; color: #202124; padding: 10px 16px; border-bottom: 1px solid #e8eaed; }
    .ga-table tr:last-child td { border-bottom: none; }
    .ga-section-title { font-size: 14px; font-weight: 500; color: #202124; }
    .ga-bar { height: 4px; border-radius: 2px; display: inline-block; vertical-align: middle; }
    .ga-bar-blue { background: #1a73e8; }
    .ga-bar-green { background: #34a853; }
    .ga-bar-yellow { background: #fbbc04; }
    .ga-bar-red { background: #ea4335; }
    .ga-period-btn { font-size: 13px; padding: 6px 16px; border-radius: 4px; font-weight: 500; transition: all 0.15s; }
    .ga-period-btn.active { background: #e8f0fe; color: #1a73e8; }
    .ga-period-btn:not(.active) { color: #5f6368; }
    .ga-period-btn:not(.active):hover { background: #f1f3f4; }
    .ga-small-table th { font-size: 10px; font-weight: 600; color: #1a73e8; text-transform: uppercase; letter-spacing: 0.3px; border-bottom: 2px dashed #1a73e8; padding: 6px 12px; }
    .ga-small-table td { font-size: 12px; color: #202124; padding: 8px 12px; border-bottom: 1px solid #e8eaed; }
</style>
@endpush

@section('content')
<div class="mb-5">
    <div class="flex items-center justify-between">
        <h1 class="ga-header">Reports snapshot</h1>
        <div class="flex items-center gap-3">
            {{-- Period --}}
            <div class="flex items-center gap-1 rounded-md border border-gray-200 bg-white p-0.5">
                <a href="{{ route('analytics.snapshot', [$project, 'days' => 7]) }}" class="ga-period-btn {{ $days === 7 ? 'active' : '' }}">7 days</a>
                <a href="{{ route('analytics.snapshot', [$project, 'days' => 28]) }}" class="ga-period-btn {{ $days === 28 ? 'active' : '' }}">28 days</a>
                <a href="{{ route('analytics.snapshot', [$project, 'days' => 90]) }}" class="ga-period-btn {{ $days === 90 ? 'active' : '' }}">90 days</a>
            </div>
            <form method="POST" action="{{ route('analytics.sync', $project) }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Sync
                </button>
            </form>
        </div>
    </div>
    @if($lastSync)
        <p class="text-xs text-gray-400 mt-1">Last synced {{ $lastSync->completed_at->diffForHumans() }}</p>
    @endif
</div>

@if(!$project->ga_property_id)
    <div class="empty-state">
        <p class="empty-state-text">Connect your GA4 property to view the reports snapshot.</p>
        <a href="{{ route('analytics.settings', $project) }}" class="btn btn-primary">Configure GA4</a>
    </div>
@elseif(isset($error))
    <div class="empty-state">
        <p class="text-red-500 mb-2">{{ $error }}</p>
        <p class="empty-state-text">Try clicking "Sync" or reconnecting your Google account.</p>
    </div>
@elseif($trafficTrend->isEmpty())
    <div class="empty-state">
        <p class="empty-state-text">No data yet. Click "Sync" to pull GA4 data.</p>
    </div>
@else

{{-- Row 1: Top-level metrics --}}
<div class="ga-card mb-4">
    <div class="grid grid-cols-2 md:grid-cols-4 divide-x divide-gray-200">
        <div class="p-5">
            <p class="ga-metric-label mb-1">Active users</p>
            <p class="ga-metric-value">{{ number_format($summary['active_users']) }}</p>
        </div>
        <div class="p-5">
            <p class="ga-metric-label mb-1">New users</p>
            <p class="ga-metric-value">{{ number_format($summary['new_users']) }}</p>
        </div>
        <div class="p-5">
            <p class="ga-metric-label mb-1">Average engagement time per active user</p>
            <p class="ga-metric-value">
                @if($summary['avg_engagement_time'] >= 60)
                    {{ floor($summary['avg_engagement_time'] / 60) }}m {{ $summary['avg_engagement_time'] % 60 }}s
                @else
                    {{ $summary['avg_engagement_time'] }}s
                @endif
            </p>
        </div>
        <div class="p-5">
            <p class="ga-metric-label mb-1">Event count</p>
            <p class="ga-metric-value">
                @if($summary['event_count'] >= 1000)
                    {{ number_format($summary['event_count'] / 1000, 1) }}k
                @else
                    {{ number_format($summary['event_count']) }}
                @endif
            </p>
        </div>
    </div>
</div>

{{-- Row 2: Top pages / screens --}}
<div class="ga-card mb-4 overflow-hidden">
    <div class="px-5 py-4 flex items-center justify-between">
        <p class="ga-section-title">Top pages/screens</p>
    </div>
    @if($topPages->count() > 0)
    <div class="overflow-x-auto">
        <table class="w-full ga-table">
            <thead>
                <tr>
                    <th class="text-left">Page title and screen class</th>
                    <th class="text-right">Views</th>
                    <th class="text-right">Active users</th>
                    <th class="text-right">Event count</th>
                    <th class="text-right">Bounce rate</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $maxViews = $topPages->max(fn($p) => is_array($p) ? ($p['page_views'] ?? 0) : $p->page_views) ?: 1;
                @endphp
                @foreach($topPages as $page)
                @php
                    $pageTitle = is_array($page) ? ($page['page_title'] ?? '') : $page->page_title;
                    $pagePath = is_array($page) ? ($page['page_path'] ?? '') : $page->page_path;
                    $pageViews = is_array($page) ? ($page['page_views'] ?? 0) : $page->page_views;
                    $activeUsers = is_array($page) ? ($page['active_users'] ?? 0) : $page->active_users;
                    $eventCount = is_array($page) ? ($page['event_count'] ?? 0) : $page->event_count;
                    $bounceRate = is_array($page) ? ($page['bounce_rate'] ?? null) : $page->bounce_rate;
                    // GA4 API returns bounce_rate as decimal (0-1), multiply by 100 for display
                    if ($bounceRate !== null && $bounceRate <= 1) {
                        $bounceRate = $bounceRate * 100;
                    }
                @endphp
                <tr>
                    <td>
                        <div class="max-w-[340px]">
                            <div class="truncate font-medium text-[13px]">{{ $pageTitle ?: $pagePath }}</div>
                            <div class="mt-1">
                                <span class="ga-bar ga-bar-blue" style="width: {{ max(4, ($pageViews / $maxViews) * 160) }}px"></span>
                            </div>
                        </div>
                    </td>
                    <td class="text-right tabular-nums">{{ number_format($pageViews) }}</td>
                    <td class="text-right tabular-nums">{{ number_format($activeUsers) }}</td>
                    <td class="text-right tabular-nums">{{ number_format($eventCount) }}</td>
                    <td class="text-right tabular-nums">
                        @if($bounceRate !== null)
                            <div class="flex items-center justify-end gap-2">
                                <span class="ga-bar {{ $bounceRate > 70 ? 'ga-bar-red' : ($bounceRate > 50 ? 'ga-bar-yellow' : 'ga-bar-green') }}" style="width: {{ max(4, $bounceRate * 0.8) }}px"></span>
                                {{ number_format($bounceRate, 1) }}%
                            </div>
                        @else
                            —
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="px-5 pb-5 text-sm text-gray-400">No page data available.</div>
    @endif
</div>

{{-- Row 3: Three small panels --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">

    {{-- Active users by source --}}
    <div class="ga-card overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100">
            <p class="text-[12px] font-medium text-gray-900">Active users by</p>
            <p class="text-[11px] text-blue-600 font-medium">First user source / medium</p>
        </div>
        <table class="w-full ga-small-table">
            <thead>
                <tr>
                    <th class="text-left">First user sourc...</th>
                    <th class="text-right">Active users</th>
                </tr>
            </thead>
            <tbody>
                @forelse($userSources as $src)
                @php
                    $srcSource = is_array($src) ? ($src['source'] ?? '(none)') : $src->source;
                    $srcMedium = is_array($src) ? ($src['medium'] ?? '(none)') : $src->medium;
                    $srcUsers = is_array($src) ? ($src['users'] ?? 0) : $src->users;
                @endphp
                <tr>
                    <td class="truncate max-w-[120px]">{{ $srcSource }} / {{ $srcMedium }}</td>
                    <td class="text-right tabular-nums">{{ number_format($srcUsers) }}</td>
                </tr>
                @empty
                <tr><td colspan="2" class="text-center text-gray-400 text-xs py-4">No data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Sessions by source --}}
    <div class="ga-card overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100">
            <p class="text-[12px] font-medium text-gray-900">Sessions by</p>
            <p class="text-[11px] text-blue-600 font-medium">Session source / medium</p>
        </div>
        <table class="w-full ga-small-table">
            <thead>
                <tr>
                    <th class="text-left">Session source /...</th>
                    <th class="text-right">Sessions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sessionSources as $src)
                @php
                    $srcSource = is_array($src) ? ($src['source'] ?? '(none)') : $src->source;
                    $srcMedium = is_array($src) ? ($src['medium'] ?? '(none)') : $src->medium;
                    $srcSessions = is_array($src) ? ($src['sessions'] ?? 0) : $src->sessions;
                @endphp
                <tr>
                    <td class="truncate max-w-[120px]">{{ $srcSource }} / {{ $srcMedium }}</td>
                    <td class="text-right tabular-nums">{{ number_format($srcSessions) }}</td>
                </tr>
                @empty
                <tr><td colspan="2" class="text-center text-gray-400 text-xs py-4">No data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- New vs Returning --}}
    <div class="ga-card overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100">
            <p class="text-[12px] font-medium text-gray-900">New vs. Returning users</p>
        </div>
        <div class="p-4">
            @if($totalNewUsers + $returningUsers > 0)
                <div style="position: relative; height: 150px;">
                    <canvas id="newVsReturningChart"></canvas>
                </div>
            @else
                <div class="flex items-center justify-center h-[150px] text-xs text-gray-400">No data</div>
            @endif
        </div>
    </div>

</div>

{{-- Users trend (bottom) --}}
<div class="ga-card p-5 mb-6">
    <div class="flex items-center justify-between mb-3">
        <p class="ga-section-title">Users over time</p>
    </div>
    <div style="position: relative; height: 220px;">
        <canvas id="usersTrendChart"></canvas>
    </div>
</div>

@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if($project->ga_property_id && $trafficTrend->count() > 0)

    // New vs Returning Doughnut
    @if($totalNewUsers + $returningUsers > 0)
    new Chart(document.getElementById('newVsReturningChart'), {
        type: 'doughnut',
        data: {
            labels: ['New', 'Returning'],
            datasets: [{
                data: [{{ $totalNewUsers }}, {{ $returningUsers }}],
                backgroundColor: ['#1a73e8', '#e8eaed'],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, padding: 8, font: { size: 10 } } }
            }
        }
    });
    @endif

    // Users trend line
    @php
        $trendLabels = $trafficTrend->pluck('date')->map(function($d) {
            return $d instanceof \Carbon\Carbon ? $d->format('M j') : \Carbon\Carbon::parse($d)->format('M j');
        });
        $trendUsers = $trafficTrend->pluck('users')->map(fn($v) => (int)$v);
    @endphp
    new Chart(document.getElementById('usersTrendChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($trendLabels) !!},
            datasets: [{
                label: 'Users',
                data: {!! json_encode($trendUsers) !!},
                borderColor: '#1a73e8',
                backgroundColor: 'rgba(26, 115, 232, 0.06)',
                fill: true,
                tension: 0.3,
                pointRadius: 0,
                pointHoverRadius: 4,
                borderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f3f4' }, ticks: { font: { size: 11 }, color: '#5f6368' } },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, color: '#5f6368', maxTicksLimit: 12 } }
            }
        }
    });

    @endif
});
</script>
@endpush
