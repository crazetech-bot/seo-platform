@extends('layouts.app')

@section('title', 'Crawl Progress — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('projects.audits.crawls', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Crawls
    </a>
    <h1 class="page-title" style="margin-top: 0.75rem">Crawl Progress</h1>
</div>

<div class="card p-6 mb-6"
    @if(in_array($batch->status, ['pending', 'running']))
        x-data="crawlPoller()"
        x-init="startPolling()"
    @endif
>
    {{-- Status Header --}}
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            @if($batch->status === 'running')
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50">
                    <div class="animate-spin rounded-full h-5 w-5 border-2 border-indigo-200 border-t-indigo-600"></div>
                </div>
                <div>
                    <span class="text-base font-semibold text-gray-900">Crawling in progress</span>
                    <span class="block text-xs text-gray-500 mt-0.5">Auto-refreshing every 5 seconds</span>
                </div>
            @elseif($batch->status === 'completed')
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-emerald-50">
                    <svg class="h-5 w-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <span class="text-base font-semibold text-emerald-700">Crawl Complete</span>
            @elseif($batch->status === 'failed')
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-rose-50">
                    <svg class="h-5 w-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <span class="text-base font-semibold text-rose-700">Crawl Failed</span>
            @else
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-gray-100">
                    <div class="h-3 w-3 rounded-full bg-gray-400"></div>
                </div>
                <span class="text-base font-semibold text-gray-600">{{ ucfirst($batch->status) }}</span>
            @endif
        </div>
        <span class="text-xs text-gray-400">Started: {{ $batch->started_at?->format('M d, Y H:i') ?? 'Pending' }}</span>
    </div>

    {{-- Progress Bar --}}
    <div class="mb-6">
        <div class="flex justify-between text-sm mb-2">
            <span class="text-gray-600 font-medium" x-text="crawled !== null ? crawled + ' pages crawled' : '{{ $batch->pages_crawled }} pages crawled'"></span>
            <span class="font-bold text-gray-900" x-text="percent !== null ? percent + '%' : '{{ $batch->progress() }}%'"></span>
        </div>
        <div class="progress-bar" style="height: 0.625rem">
            <div class="progress-bar-fill {{ $batch->status === 'completed' ? 'bg-emerald-500' : ($batch->status === 'failed' ? 'bg-rose-500' : 'bg-indigo-500') }}"
                 :style="'width: ' + (percent !== null ? percent : {{ $batch->progress() }}) + '%'"></div>
        </div>
    </div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="stat-card text-center">
            <div class="text-xl font-bold text-gray-800 tabular-nums" x-text="discovered !== null ? discovered : '{{ $batch->pages_discovered }}'"></div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Discovered</div>
        </div>
        <div class="stat-card text-center">
            <div class="text-xl font-bold text-emerald-600 tabular-nums" x-text="crawled !== null ? crawled : '{{ $batch->pages_crawled }}'"></div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Crawled</div>
        </div>
        <div class="stat-card text-center">
            <div class="text-xl font-bold text-rose-600 tabular-nums" x-text="failed !== null ? failed : '{{ $batch->pages_failed }}'"></div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Failed</div>
        </div>
        <div class="stat-card text-center">
            <div class="text-xl font-bold tabular-nums {{ ($batch->avg_seo_score ?? 0) >= 80 ? 'text-emerald-600' : (($batch->avg_seo_score ?? 0) >= 60 ? 'text-amber-600' : 'text-rose-600') }}">
                {{ $batch->avg_seo_score ? number_format($batch->avg_seo_score, 1) : '—' }}
            </div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Avg Score</div>
        </div>
        <div class="stat-card text-center">
            <div class="text-xl font-bold text-orange-600 tabular-nums">{{ $batch->total_issues }}</div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Issues</div>
        </div>
    </div>

    @if($batch->error_message)
        <div class="mt-5 p-3.5 bg-rose-50 border border-rose-200/60 rounded-xl text-sm text-rose-700 flex items-start gap-2">
            <svg class="h-4 w-4 text-rose-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            {{ $batch->error_message }}
        </div>
    @endif

    @if($batch->status === 'completed')
        <div class="mt-6 text-center">
            <a href="{{ route('projects.audits.index', $project) }}" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                View Full Results
            </a>
        </div>
    @endif
</div>

{{-- Pages List --}}
@if($batch->pageAudits->count() > 0)
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-2">
        <svg class="h-[18px] w-[18px] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        <h2 class="text-sm font-semibold text-gray-700">Crawled Pages</h2>
    </div>
    <div class="divide-y divide-gray-100">
        @foreach($batch->pageAudits->sortBy('seo_score') as $audit)
        <div class="px-5 py-3.5 flex items-center justify-between table-row">
            <div class="flex-1 min-w-0 mr-4">
                <p class="text-sm font-medium text-gray-900 truncate">{{ $audit->url }}</p>
                <p class="text-[11px] text-gray-400 mt-0.5">{{ $audit->title ?? 'No title' }}</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="badge text-xs font-bold
                    {{ $audit->getGradeColor() === 'green' ? 'bg-emerald-100 text-emerald-700' :
                       ($audit->getGradeColor() === 'red' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                    {{ $audit->getSeoGrade() }} ({{ number_format($audit->seo_score, 0) }})
                </span>
                @if($audit->critical_issues > 0)
                    <span class="text-[11px] font-medium text-rose-600">{{ $audit->critical_issues }} critical</span>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

@push('scripts')
<script>
function crawlPoller() {
    return {
        crawled: null,
        discovered: null,
        failed: null,
        percent: null,
        intervalId: null,

        startPolling() {
            this.intervalId = setInterval(() => this.poll(), 3000);
        },

        async poll() {
            try {
                const res = await fetch('{{ route("projects.audits.crawl-progress", $project) }}');
                const data = await res.json();

                this.crawled = data.pages_crawled;
                this.discovered = data.pages_discovered;
                this.failed = data.pages_failed;
                this.percent = data.percent;

                if (data.status === 'completed' || data.status === 'failed') {
                    clearInterval(this.intervalId);
                    // Reload page once to show final state with all crawled pages
                    setTimeout(() => window.location.reload(), 1000);
                }
            } catch (e) {
                // Silently ignore fetch errors
            }
        }
    };
}
</script>
@endpush
@endsection
