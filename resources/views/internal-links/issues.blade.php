@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title">Issues</h1>
        </div>
        <a href="{{ route('internal-links.exportIssues', $project) }}" class="btn btn-secondary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Export CSV
        </a>
    </div>

    {{-- Summary counts --}}
    <div class="grid grid-cols-5 gap-3 mb-5">
        <div class="stat-card text-center">
            <p class="text-xl font-bold text-gray-900">{{ $counts->total ?? 0 }}</p>
            <p class="text-xs text-gray-500">Total</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-xl font-bold text-red-600">{{ $counts->critical_count ?? 0 }}</p>
            <p class="text-xs text-gray-500">Critical</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-xl font-bold text-amber-600">{{ $counts->warning_count ?? 0 }}</p>
            <p class="text-xs text-gray-500">Warnings</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-xl font-bold text-blue-600">{{ $counts->info_count ?? 0 }}</p>
            <p class="text-xs text-gray-500">Info</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-xl font-bold text-emerald-600">{{ $counts->fixed_count ?? 0 }}</p>
            <p class="text-xs text-gray-500">Fixed</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-4 mb-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by URL..."
                   class="form-input w-64">
            <select name="severity" class="form-select">
                <option value="">All Severities</option>
                <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical</option>
                <option value="warning" {{ request('severity') === 'warning' ? 'selected' : '' }}>Warning</option>
                <option value="info" {{ request('severity') === 'info' ? 'selected' : '' }}>Info</option>
            </select>
            <select name="type" class="form-select">
                <option value="">All Types</option>
                <option value="broken_link" {{ request('type') === 'broken_link' ? 'selected' : '' }}>Broken Links</option>
                <option value="orphan_page" {{ request('type') === 'orphan_page' ? 'selected' : '' }}>Orphan Pages</option>
                <option value="sink_page" {{ request('type') === 'sink_page' ? 'selected' : '' }}>Sink Pages</option>
                <option value="generic_anchor" {{ request('type') === 'generic_anchor' ? 'selected' : '' }}>Generic Anchors</option>
                <option value="deep_page" {{ request('type') === 'deep_page' ? 'selected' : '' }}>Deep Pages</option>
                <option value="over_linked" {{ request('type') === 'over_linked' ? 'selected' : '' }}>Over-linked</option>
                <option value="no_follow_internal" {{ request('type') === 'no_follow_internal' ? 'selected' : '' }}>Nofollow Internal</option>
                <option value="missing_opportunity" {{ request('type') === 'missing_opportunity' ? 'selected' : '' }}>Missing Opportunity</option>
            </select>
            <select name="status" class="form-select">
                <option value="open" {{ request('status', 'open') === 'open' ? 'selected' : '' }}>Open</option>
                <option value="fixed" {{ request('status') === 'fixed' ? 'selected' : '' }}>Fixed</option>
                <option value="ignored" {{ request('status') === 'ignored' ? 'selected' : '' }}>Ignored</option>
                <option value="" {{ request('status') === '' ? 'selected' : '' }}>All Statuses</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    {{-- Issues list --}}
    <div class="space-y-3">
        @forelse($issues as $issue)
            <div class="card p-4">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-2">
                            @php
                                $sevColors = ['critical' => 'badge-danger', 'warning' => 'badge-warning', 'info' => 'badge-info'];
                            @endphp
                            <span class="badge {{ $sevColors[$issue->severity] ?? '' }}">{{ ucfirst($issue->severity) }}</span>
                            <span class="text-xs text-gray-400 font-medium">{{ str_replace('_', ' ', ucfirst($issue->issue_type)) }}</span>
                        </div>

                        <p class="text-sm text-gray-700 mb-2">{{ $issue->description }}</p>

                        <div class="bg-emerald-50 border border-emerald-100 rounded-lg px-3 py-2 mb-2">
                            <p class="text-xs text-emerald-700"><strong>Fix:</strong> {{ $issue->recommendation }}</p>
                        </div>

                        @if($issue->source_url || $issue->target_url)
                            <div class="flex items-center gap-2 text-xs text-gray-400">
                                @if($issue->source_url)
                                    <span class="truncate max-w-[250px]" title="{{ $issue->source_url }}">{{ parse_url($issue->source_url, PHP_URL_PATH) ?: $issue->source_url }}</span>
                                @endif
                                @if($issue->source_url && $issue->target_url)
                                    <svg class="h-3 w-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                @endif
                                @if($issue->target_url)
                                    <span class="truncate max-w-[250px]" title="{{ $issue->target_url }}">{{ parse_url($issue->target_url, PHP_URL_PATH) ?: $issue->target_url }}</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        @if($issue->status === 'open')
                            <form method="POST" action="{{ route('internal-links.updateIssue', [$project, $issue]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="fixed">
                                <button type="submit" class="btn btn-xs badge-success">Mark Fixed</button>
                            </form>
                            <form method="POST" action="{{ route('internal-links.updateIssue', [$project, $issue]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="ignored">
                                <button type="submit" class="btn btn-xs btn-ghost">Ignore</button>
                            </form>
                        @else
                            <span class="badge {{ $issue->status === 'fixed' ? 'badge-success' : 'badge-neutral' }}">{{ ucfirst($issue->status) }}</span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-8 text-center">
                <p class="text-gray-400">No issues found matching your filters.</p>
            </div>
        @endforelse
    </div>

    @if($issues->hasPages())
        <div class="mt-4">{{ $issues->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
