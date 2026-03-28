@extends('layouts.app')
@section('title', $sitemap->name . ' — Sitemap Analyzer')

@section('content')
<div x-data="sitemapDashboard()" x-init="init()">
    {{-- Header --}}
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.index') }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                All Projects
            </a>
            <h1 class="page-title">{{ $sitemap->name }}</h1>
            <p class="page-subtitle">{{ $sitemap->domain }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <form method="POST" action="{{ route('sitemaps.refresh', $sitemap) }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Re-analyze
                </button>
            </form>
            <a href="{{ route('sitemaps.generate', $sitemap) }}" class="btn btn-primary">
                Generate Sitemap
            </a>
            <form method="POST" action="{{ route('sitemaps.destroy', $sitemap) }}" onsubmit="return confirm('Delete this project and all its data?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Delete
                </button>
            </form>
        </div>
    </div>

    {{-- Analysis in progress --}}
    @if(!in_array($sitemap->status, ['completed', 'failed']))
        <div class="card p-6 mb-6" x-show="status !== 'completed' && status !== 'failed'">
            <div class="flex items-center gap-4">
                <div class="animate-spin rounded-full h-8 w-8 border-2 border-indigo-600 border-t-transparent"></div>
                <div>
                    <p class="text-sm font-medium text-gray-900">Analysis in progress...</p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Status: <span class="font-medium text-indigo-600" x-text="status">{{ $sitemap->status }}</span>
                        <span x-show="totalFiles > 0"> · <span x-text="totalFiles">0</span> sitemaps found</span>
                        <span x-show="totalUrls > 0"> · <span x-text="totalUrls">0</span> URLs</span>
                        <span x-show="totalIssues > 0"> · <span x-text="totalIssues">0</span> issues</span>
                    </p>
                </div>
            </div>
        </div>
    @endif

    @if($sitemap->status === 'failed')
        <div class="mb-5 rounded-lg bg-red-50 p-3.5 border border-red-200/60">
            <p class="text-sm text-red-700 font-medium">Analysis failed</p>
            <p class="text-sm text-red-600 mt-1">{{ $sitemap->error_message }}</p>
        </div>
    @endif

    @if($sitemap->status === 'completed')
        {{-- Health Score + Category Breakdown --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
            {{-- Health Ring --}}
            <div class="card p-6 flex flex-col items-center justify-center">
                <canvas id="healthChart" width="180" height="180"></canvas>
                <p class="text-sm font-medium text-gray-500 mt-3">Sitemap Health</p>
            </div>

            {{-- Category Scores --}}
            <div class="card p-5 lg:col-span-2">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Score Breakdown</h3>
                <div class="space-y-3">
                    @foreach($categories as $key => $cat)
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-medium text-gray-600">{{ str_replace('_', ' ', ucfirst($key)) }}</span>
                                <span class="text-xs font-semibold text-gray-900">{{ $cat['score'] }}/{{ $cat['max'] }}</span>
                            </div>
                            <div class="progress-bar">
                                @php $pct = $cat['max'] > 0 ? ($cat['score'] / $cat['max']) * 100 : 0; @endphp
                                <div class="progress-bar-fill {{ $pct >= 80 ? 'bg-emerald-500' : ($pct >= 50 ? 'bg-amber-500' : 'bg-red-500') }}"
                                     style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Stat Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-gray-900">{{ $sitemap->urls_count }}</p>
                <p class="text-xs text-gray-500 mt-1">Total URLs</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-gray-900">{{ $sitemap->files_count }}</p>
                <p class="text-xs text-gray-500 mt-1">Sitemaps</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold {{ $brokenCount > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $brokenCount }}</p>
                <p class="text-xs text-gray-500 mt-1">Broken URLs</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold {{ $redirectedCount > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $redirectedCount }}</p>
                <p class="text-xs text-gray-500 mt-1">Redirected</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold {{ $noindexCount > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $noindexCount }}</p>
                <p class="text-xs text-gray-500 mt-1">Noindex</p>
            </div>
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-gray-900">{{ $sitemap->issues_count }}</p>
                <p class="text-xs text-gray-500 mt-1">Open Issues</p>
            </div>
        </div>

        {{-- Quick Links --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <a href="{{ route('sitemaps.files', $sitemap) }}" class="card p-4 hover:border-indigo-200 text-center">
                <svg class="h-6 w-6 text-indigo-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                <p class="text-sm font-medium text-gray-900">Sitemap Files</p>
                <p class="text-xs text-gray-500">{{ $files->count() }} files</p>
            </a>
            <a href="{{ route('sitemaps.urls', $sitemap) }}" class="card p-4 hover:border-indigo-200 text-center">
                <svg class="h-6 w-6 text-indigo-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                <p class="text-sm font-medium text-gray-900">All URLs</p>
                <p class="text-xs text-gray-500">{{ $sitemap->urls_count }} URLs</p>
            </a>
            <a href="{{ route('sitemaps.issues', $sitemap) }}" class="card p-4 hover:border-indigo-200 text-center">
                <svg class="h-6 w-6 text-red-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                <p class="text-sm font-medium text-gray-900">Issues</p>
                <p class="text-xs text-gray-500">{{ $sitemap->issues_count }} open</p>
            </a>
            <a href="{{ route('sitemaps.comparison', $sitemap) }}" class="card p-4 hover:border-indigo-200 text-center">
                <svg class="h-6 w-6 text-purple-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                <p class="text-sm font-medium text-gray-900">Coverage</p>
                <p class="text-xs text-gray-500">Sitemap vs Crawl vs GSC</p>
            </a>
        </div>

        {{-- Critical Issues + AI Recommendations --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
            {{-- Critical Issues --}}
            <div class="card p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-gray-900">Critical Issues</h3>
                    <a href="{{ route('sitemaps.issues', $sitemap) }}" class="text-xs text-indigo-600 hover:text-indigo-800">View all</a>
                </div>
                @forelse($criticalIssues as $issue)
                    <div class="flex items-start gap-3 py-2.5 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                        <span class="badge badge-danger mt-0.5">Critical</span>
                        <div class="min-w-0">
                            <p class="text-sm text-gray-900 font-medium">{{ $issue->title }}</p>
                            @if($issue->affected_url)
                                <p class="text-xs text-gray-500 truncate mt-0.5">{{ $issue->affected_url }}</p>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 py-4 text-center">No critical issues found!</p>
                @endforelse
            </div>

            {{-- AI Recommendations --}}
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">AI Recommendations</h3>
                @if(!empty($aiAnalysis['recommendations'] ?? []))
                    @foreach(array_slice($aiAnalysis['recommendations'], 0, 3) as $rec)
                        <div class="py-2.5 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                            <div class="flex items-center gap-2 mb-1">
                                <p class="text-sm font-medium text-gray-900">{{ $rec['title'] ?? 'Recommendation' }}</p>
                                @if(isset($rec['impact']))
                                    <span class="badge {{ $rec['impact'] === 'high' ? 'badge-danger' : ($rec['impact'] === 'medium' ? 'badge-warning' : 'badge-info') }}">
                                        {{ ucfirst($rec['impact']) }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500">{{ $rec['description'] ?? '' }}</p>
                        </div>
                    @endforeach
                @else
                    <p class="text-sm text-gray-500 py-4 text-center">AI recommendations will appear after analysis.</p>
                @endif
            </div>
        </div>

        {{-- Sitemap Files Table --}}
        <div class="card overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">Discovered Sitemaps</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="table-header">
                            <th class="th">URL</th>
                            <th class="th text-center">Type</th>
                            <th class="th text-center">URLs</th>
                            <th class="th text-center">Size</th>
                            <th class="th text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($files as $file)
                            <tr class="table-row">
                                <td class="td">
                                    <p class="text-sm text-gray-900 truncate max-w-xs" title="{{ $file->url }}">{{ $file->url }}</p>
                                    <p class="text-xs text-gray-400 mt-0.5">via {{ str_replace('_', ' ', $file->discovery_method) }}</p>
                                </td>
                                <td class="td text-center">
                                    <span class="badge {{ match($file->type) {
                                        'index' => 'bg-purple-100 text-purple-700',
                                        'news' => 'bg-blue-100 text-blue-700',
                                        'image' => 'bg-green-100 text-green-700',
                                        'video' => 'bg-amber-100 text-amber-700',
                                        default => 'badge-neutral',
                                    } }}">{{ $file->type }}</span>
                                </td>
                                <td class="td text-center text-sm text-gray-700">{{ number_format($file->urls_count) }}</td>
                                <td class="td text-center text-sm text-gray-500">{{ $file->formattedSize() }}</td>
                                <td class="td text-center">
                                    @if($file->is_valid && $file->http_status && $file->http_status < 400)
                                        <span class="badge badge-success">OK</span>
                                    @else
                                        <span class="badge badge-danger">{{ $file->http_status ?? 'Error' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
function sitemapDashboard() {
    return {
        status: '{{ $sitemap->status }}',
        totalFiles: {{ $sitemap->total_files }},
        totalUrls: {{ $sitemap->total_urls }},
        totalIssues: {{ $sitemap->total_issues }},
        healthScore: {{ $sitemap->health_score ?? 0 }},
        polling: null,

        init() {
            if (!['completed', 'failed'].includes(this.status)) {
                this.startPolling();
            }
            @if($sitemap->status === 'completed' && $sitemap->health_score !== null)
                this.renderHealthChart();
            @endif
        },

        startPolling() {
            this.polling = setInterval(() => {
                fetch('{{ route("sitemaps.status", $sitemap) }}')
                    .then(r => r.json())
                    .then(data => {
                        this.status = data.status;
                        this.totalFiles = data.total_files;
                        this.totalUrls = data.total_urls;
                        this.totalIssues = data.total_issues;
                        this.healthScore = data.health_score;

                        if (data.status === 'completed' || data.status === 'failed') {
                            clearInterval(this.polling);
                            location.reload();
                        }
                    });
            }, 3000);
        },

        renderHealthChart() {
            const score = {{ $sitemap->health_score ?? 0 }};
            const color = score >= 80 ? '#10b981' : (score >= 50 ? '#f59e0b' : '#ef4444');
            const ctx = document.getElementById('healthChart');
            if (!ctx) return;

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
                    }
                },
                plugins: [{
                    id: 'centerText',
                    afterDraw(chart) {
                        const { ctx, width, height } = chart;
                        ctx.save();
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        ctx.font = 'bold 32px Inter, sans-serif';
                        ctx.fillStyle = '#111827';
                        ctx.fillText(score, width / 2, height / 2);
                        ctx.restore();
                    }
                }]
            });
        }
    }
}
</script>
@endpush
@endsection
