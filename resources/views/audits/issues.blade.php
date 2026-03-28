@extends('layouts.app')

@section('title', 'All Issues — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('projects.audits.index', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Results
    </a>
    <h1 class="page-title" style="margin-top: 0.75rem">All SEO Issues</h1>
    <p class="page-subtitle">{{ $project->domain }} — site-wide issue overview</p>
</div>

{{-- Category Filter Badges --}}
<div class="flex flex-wrap gap-2 mb-5">
    <a href="{{ route('projects.audits.issues', $project) }}"
       class="px-3 py-1.5 rounded-full text-xs font-medium transition-all {{ !request('category') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:border-gray-300 hover:bg-gray-50' }}">
        All ({{ $categoryCounts->sum() }})
    </a>
    @foreach($categoryCounts as $cat => $count)
        <a href="{{ route('projects.audits.issues', array_merge(['project' => $project->id], request()->all(), ['category' => $cat])) }}"
           class="px-3 py-1.5 rounded-full text-xs font-medium transition-all {{ request('category') === $cat ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:border-gray-300 hover:bg-gray-50' }}">
            {{ ucfirst(str_replace('_', ' ', $cat)) }} ({{ $count }})
        </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card p-4 mb-5">
    <form method="GET" class="flex flex-wrap items-center gap-3">
        @if(request('category'))
            <input type="hidden" name="category" value="{{ request('category') }}">
        @endif
        <select name="severity" class="form-select">
            <option value="">All Severities</option>
            <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical</option>
            <option value="warning" {{ request('severity') === 'warning' ? 'selected' : '' }}>Warning</option>
            <option value="info" {{ request('severity') === 'info' ? 'selected' : '' }}>Info</option>
        </select>
        <select name="status" class="form-select">
            <option value="open" {{ request('status', 'open') === 'open' ? 'selected' : '' }}>Open</option>
            <option value="fixed" {{ request('status') === 'fixed' ? 'selected' : '' }}>Fixed</option>
            <option value="ignored" {{ request('status') === 'ignored' ? 'selected' : '' }}>Ignored</option>
            <option value="" {{ request('status') === '' ? 'selected' : '' }}>All Statuses</option>
        </select>
        @if($batches->isNotEmpty())
        <select name="batch" class="form-select">
            <option value="">All Crawls</option>
            @foreach($batches as $b)
                <option value="{{ $b->id }}" {{ request('batch') == $b->id ? 'selected' : '' }}>
                    Crawl #{{ $b->id }} ({{ $b->created_at->format('M d') }}, {{ $b->pages_crawled }} pages)
                </option>
            @endforeach
        </select>
        @endif
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
    @if($latestBatch ?? false)
    <a href="{{ route('projects.audits.export', [$project, $latestBatch]) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-500 hover:text-gray-700 transition-colors mt-2 md:mt-0">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Export CSV
    </a>
    @endif
</div>

{{-- Bulk Actions & Issue List --}}
<div x-data="{ selected: [], selectAll: false }" class="card overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50/80">
        <label class="flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" x-model="selectAll" @click="selected = selectAll ? [] : [{{ $issues->pluck('id')->join(',') }}]" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
            <span class="text-xs font-medium">Select All</span>
        </label>
        <div x-show="selected.length > 0" class="flex items-center gap-2" x-transition>
            <span class="text-xs font-medium text-gray-500" x-text="selected.length + ' selected'"></span>
            <form method="POST" action="{{ route('projects.audits.bulk-update-issues', $project) }}" class="flex items-center gap-1.5">
                @csrf @method('PATCH')
                <template x-for="id in selected"><input type="hidden" name="issue_ids[]" :value="id"></template>
                <button type="submit" name="status" value="fixed" class="badge bg-emerald-100 text-emerald-700 hover:bg-emerald-200 transition-colors cursor-pointer">Mark Fixed</button>
                <button type="submit" name="status" value="ignored" class="badge bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors cursor-pointer">Ignore</button>
            </form>
        </div>
    </div>

    <div class="divide-y divide-gray-100">
        @forelse($issues as $issue)
        <div class="px-5 py-4 flex items-start gap-3 table-row">
            <input type="checkbox" :value="{{ $issue->id }}" x-model="selected" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 mt-1">
            <div class="mt-1.5 flex-shrink-0 w-2 h-2 rounded-full {{ $issue->severity === 'critical' ? 'bg-rose-500' : ($issue->severity === 'warning' ? 'bg-amber-500' : 'bg-blue-500') }}"></div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="text-sm font-medium text-gray-900">{{ $issue->title }}</h4>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="badge {{ $issue->severity === 'critical' ? 'bg-rose-100 text-rose-700' : ($issue->severity === 'warning' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') }}">
                            {{ ucfirst($issue->severity) }}
                        </span>
                        <span class="text-[11px] text-gray-400 tabular-nums">Impact {{ number_format($issue->impact_score, 0) }}</span>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mt-1">{{ $issue->description }}</p>
                @if($issue->pageAudit)
                    <a href="{{ route('projects.audits.show', [$project, $issue->pageAudit]) }}" class="text-[11px] font-medium text-indigo-600 hover:text-indigo-700 mt-1 inline-block transition-colors">
                        {{ Str::limit($issue->pageAudit->url, 60) }}
                    </a>
                @endif
                <div class="mt-2 p-2.5 bg-emerald-50/70 rounded-lg text-xs text-emerald-800 border border-emerald-100">{{ $issue->recommendation }}</div>
            </div>
        </div>
        @empty
        <div class="empty-state">
            <div class="empty-state-icon" style="background: #ecfdf5">
                <svg class="h-6 w-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <p class="empty-state-title">No issues match your filters</p>
            <p class="empty-state-text">Great job!</p>
        </div>
        @endforelse
    </div>

    @if($issues->hasPages())
    <div class="px-4 py-3 border-t border-gray-100">{{ $issues->links() }}</div>
    @endif
</div>
@endsection
