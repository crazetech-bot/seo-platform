@extends('layouts.app')
@section('content')
<div x-data="{ status: '{{ $project->status }}' }" x-init="
    @if($project->status !== 'completed' && $project->status !== 'failed')
        let poll = setInterval(async () => {
            let res = await fetch('{{ route('local-seo.status', $project) }}');
            let data = await res.json();
            status = data.status;
            if (data.status === 'completed' || data.status === 'failed') {
                clearInterval(poll);
                window.location.reload();
            }
        }, 3000);
    @endif
">
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Local SEO Projects</a>
            <h1 class="page-title">{{ $project->business_name }}</h1>
            <p class="page-subtitle">{{ $project->primary_city }}{{ $project->primary_state ? ', ' . $project->primary_state : '' }} &middot; {{ $project->primary_category ?? 'Uncategorized' }}</p>
        </div>
        <div class="flex gap-2">
            <form method="POST" action="{{ route('local-seo.gbp.refresh', $project) }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Sync GBP
                </button>
            </form>
        </div>
    </div>

    {{-- Scanning state --}}
    <template x-if="status === 'pending' || status === 'scanning'">
        <div class="card p-8 text-center mb-6">
            <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-indigo-600 mx-auto mb-3"></div>
            <p class="text-sm text-gray-600 font-medium">Syncing your Local SEO data...</p>
            <p class="text-xs text-gray-400 mt-1">This may take a few minutes</p>
        </div>
    </template>

    <template x-if="status === 'completed' || status === 'failed'">
        <div>
            {{-- Score + Stats Row --}}
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mb-6">
                {{-- Score Ring --}}
                <div class="card p-5 flex flex-col items-center justify-center" style="min-height: 200px;">
                    <canvas id="scoreChart" width="150" height="150"></canvas>
                    <p class="text-xs text-gray-500 mt-2">Local SEO Score</p>
                </div>

                {{-- GBP Snapshot --}}
                <div class="card p-5 lg:col-span-3">
                    <h3 class="text-sm font-semibold text-gray-900 mb-3">Google Business Profile</h3>
                    @if($gbp)
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="text-center">
                                <div class="flex items-center justify-center gap-1 mb-1">
                                    <span class="text-xl font-bold text-amber-500">{{ $gbp->avg_rating }}</span>
                                    <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                </div>
                                <p class="text-xs text-gray-500">{{ $gbp->total_reviews }} reviews</p>
                            </div>
                            <div class="text-center">
                                <p class="text-xl font-bold {{ $gbp->is_verified ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $gbp->is_verified ? 'Verified' : 'Unverified' }}
                                </p>
                                <p class="text-xs text-gray-500">Status</p>
                            </div>
                            <div class="text-center">
                                <p class="text-xl font-bold text-gray-900">{{ $gbp->completeness_score }}%</p>
                                <p class="text-xs text-gray-500">Complete</p>
                            </div>
                            <div class="text-center">
                                <p class="text-xl font-bold text-gray-900">{{ $gbp->photos_count }}</p>
                                <p class="text-xs text-gray-500">Photos</p>
                            </div>
                        </div>

                        @if($insightsSummary)
                            <div class="grid grid-cols-3 gap-3 mt-4 pt-3 border-t border-gray-100">
                                <div class="text-center">
                                    <p class="text-lg font-bold text-gray-900">{{ number_format(($insightsSummary->total_views_search ?? 0) + ($insightsSummary->total_views_maps ?? 0)) }}</p>
                                    <p class="text-[10px] text-gray-400">Views (30d)</p>
                                </div>
                                <div class="text-center">
                                    <p class="text-lg font-bold text-gray-900">{{ number_format($insightsSummary->total_clicks ?? 0) }}</p>
                                    <p class="text-[10px] text-gray-400">Website Clicks</p>
                                </div>
                                <div class="text-center">
                                    <p class="text-lg font-bold text-gray-900">{{ number_format($insightsSummary->total_calls ?? 0) }}</p>
                                    <p class="text-[10px] text-gray-400">Phone Calls</p>
                                </div>
                            </div>
                        @endif
                    @else
                        <p class="text-sm text-gray-400">No GBP profile linked yet. Connect your Google account with Business Profile access.</p>
                    @endif
                </div>
            </div>

            {{-- Stats Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <a href="{{ route('local-seo.keywords', $project) }}" class="stat-card text-center hover:border-indigo-200">
                    <p class="text-2xl font-bold text-indigo-600">{{ $inPackCount }}/{{ $totalKeywords }}</p>
                    <p class="text-xs text-gray-500 mt-1">In Local Pack</p>
                </a>
                <a href="{{ route('local-seo.nap', $project) }}" class="stat-card text-center hover:border-indigo-200">
                    <p class="text-2xl font-bold {{ $napScore >= 80 ? 'text-emerald-600' : ($napScore >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $napScore }}%</p>
                    <p class="text-xs text-gray-500 mt-1">NAP Consistency</p>
                </a>
                <a href="{{ route('local-seo.audit', $project) }}" class="stat-card text-center hover:border-indigo-200">
                    <p class="text-2xl font-bold {{ $criticalCount > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $criticalCount }}</p>
                    <p class="text-xs text-gray-500 mt-1">Critical Issues</p>
                </a>
                <a href="{{ route('local-seo.competitors', $project) }}" class="stat-card text-center hover:border-indigo-200">
                    <p class="text-2xl font-bold text-gray-900">{{ $project->competitors_count }}</p>
                    <p class="text-xs text-gray-500 mt-1">Competitors</p>
                </a>
            </div>

            {{-- Quick Links --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <a href="{{ route('local-seo.gbp.profile', $project) }}" class="card p-4 text-center hover:border-indigo-200">
                    <svg class="w-6 h-6 mx-auto text-indigo-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <p class="text-xs font-medium text-gray-700">GBP Profile</p>
                </a>
                <a href="{{ route('local-seo.gbp.reviews', $project) }}" class="card p-4 text-center hover:border-indigo-200">
                    <svg class="w-6 h-6 mx-auto text-amber-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                    <p class="text-xs font-medium text-gray-700">Reviews</p>
                </a>
                <a href="{{ route('local-seo.nap.citations', $project) }}" class="card p-4 text-center hover:border-indigo-200">
                    <svg class="w-6 h-6 mx-auto text-emerald-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-xs font-medium text-gray-700">Citations</p>
                </a>
                <a href="{{ route('local-seo.gbp.insights', $project) }}" class="card p-4 text-center hover:border-indigo-200">
                    <svg class="w-6 h-6 mx-auto text-blue-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <p class="text-xs font-medium text-gray-700">Insights</p>
                </a>
            </div>

            {{-- Open Issues --}}
            @if($auditIssues->where('severity', 'critical')->count() > 0)
                <div class="mt-6">
                    <h3 class="text-sm font-semibold text-gray-900 mb-3">Critical Issues</h3>
                    <div class="space-y-2">
                        @foreach($auditIssues->where('severity', 'critical')->take(5) as $issue)
                            <div class="card p-3 border-l-4 border-red-400">
                                <p class="text-sm font-medium text-gray-900">{{ $issue->title }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $issue->recommendation }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </template>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const score = {{ $project->local_seo_score ?? 0 }};
    const color = score >= 80 ? '#059669' : (score >= 50 ? '#d97706' : '#dc2626');
    const ctx = document.getElementById('scoreChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [score, 100 - score],
                    backgroundColor: [color, '#f3f4f6'],
                    borderWidth: 0,
                }]
            },
            options: {
                cutout: '75%',
                responsive: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false },
                },
            },
            plugins: [{
                id: 'centerText',
                afterDraw(chart) {
                    const { ctx, chartArea: { width, height, top } } = chart;
                    ctx.save();
                    ctx.font = 'bold 28px Inter, sans-serif';
                    ctx.fillStyle = color;
                    ctx.textAlign = 'center';
                    ctx.fillText(score, width / 2, top + height / 2 + 10);
                    ctx.restore();
                }
            }]
        });
    }
});
</script>
@endpush
@endsection
