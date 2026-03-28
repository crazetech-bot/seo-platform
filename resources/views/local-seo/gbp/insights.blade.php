@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->business_name }}</a>
            <h1 class="page-title">GBP Insights</h1>
        </div>
    </div>

    @if(!$gbp)
        <div class="card p-8 text-center text-gray-400">No GBP profile linked.</div>
    @else
        {{-- Date range picker --}}
        <nav class="tab-nav mb-4">
            @foreach([7, 30, 90] as $d)
                <a href="?days={{ $d }}" class="tab-link {{ request('days', 30) == $d ? 'active' : '' }}">
                    Last {{ $d }} days
                </a>
            @endforeach
        </nav>

        {{-- Stat cards --}}
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-gray-900">{{ number_format($insights->sum('views_search') + $insights->sum('views_maps')) }}</p>
                <p class="text-xs text-gray-500 mt-1">Total Views</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-blue-600">{{ number_format($insights->sum('clicks_website')) }}</p>
                <p class="text-xs text-gray-500 mt-1">Website Clicks</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-emerald-600">{{ number_format($insights->sum('clicks_directions')) }}</p>
                <p class="text-xs text-gray-500 mt-1">Directions</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-amber-600">{{ number_format($insights->sum('clicks_phone')) }}</p>
                <p class="text-xs text-gray-500 mt-1">Phone Calls</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-purple-600">{{ number_format($insights->sum('photo_views')) }}</p>
                <p class="text-xs text-gray-500 mt-1">Photo Views</p>
            </div>
        </div>

        {{-- Charts --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Views Over Time</h3>
                <div style="height: 250px;"><canvas id="viewsChart"></canvas></div>
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Actions Over Time</h3>
                <div style="height: 250px;"><canvas id="actionsChart"></canvas></div>
            </div>
        </div>

        {{-- Search Type Breakdown --}}
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-900 mb-3">Search Type Breakdown</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex justify-center"><canvas id="searchTypeChart" width="200" height="200"></canvas></div>
                <div class="flex flex-col justify-center space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-indigo-500"></span>
                        <span class="text-sm text-gray-700">Direct ({{ number_format($searchTypes['direct']) }})</span>
                        <span class="text-xs text-gray-400 ml-auto">Searched your name</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                        <span class="text-sm text-gray-700">Discovery ({{ number_format($searchTypes['discovery']) }})</span>
                        <span class="text-xs text-gray-400 ml-auto">Searched category/service</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                        <span class="text-sm text-gray-700">Branded ({{ number_format($searchTypes['branded']) }})</span>
                        <span class="text-xs text-gray-400 ml-auto">Brand + service</span>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const insights = @json($insights);

    if (insights.length > 0) {
        const labels = insights.map(i => i.date);

        new Chart(document.getElementById('viewsChart'), {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Search Views', data: insights.map(i => i.views_search), borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.1)', fill: true, tension: 0.3 },
                    { label: 'Maps Views', data: insights.map(i => i.views_maps), borderColor: '#8b5cf6', backgroundColor: 'rgba(139,92,246,0.1)', fill: true, tension: 0.3 },
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { x: { display: false } } }
        });

        new Chart(document.getElementById('actionsChart'), {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Calls', data: insights.map(i => i.clicks_phone), borderColor: '#059669', tension: 0.3 },
                    { label: 'Clicks', data: insights.map(i => i.clicks_website), borderColor: '#3b82f6', tension: 0.3 },
                    { label: 'Directions', data: insights.map(i => i.clicks_directions), borderColor: '#d97706', tension: 0.3 },
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { x: { display: false } } }
        });
    }

    const searchTypes = @json($searchTypes);
    new Chart(document.getElementById('searchTypeChart'), {
        type: 'doughnut',
        data: {
            labels: ['Direct', 'Discovery', 'Branded'],
            datasets: [{ data: [searchTypes.direct, searchTypes.discovery, searchTypes.branded], backgroundColor: ['#6366f1', '#059669', '#d97706'], borderWidth: 0 }]
        },
        options: { responsive: false, plugins: { legend: { display: false } }, cutout: '65%' }
    });
});
</script>
@endpush
@endsection