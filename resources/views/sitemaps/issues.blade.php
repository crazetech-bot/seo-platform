@extends('layouts.app')
@section('title', 'Issues — ' . $sitemap->name)

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.show', $sitemap) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $sitemap->name }}
            </a>
            <h1 class="page-title">Sitemap Issues</h1>
            <p class="page-subtitle">Review and resolve sitemap problems</p>
        </div>
        <div class="flex items-center gap-2.5">
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-red-600">{{ $criticalCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Critical</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-amber-600">{{ $warningCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Warnings</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-blue-600">{{ $infoCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Info</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $criticalCount + $warningCount + $infoCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Total Open</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ $fixedCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Fixed</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-4 mb-4">
        <form method="GET" action="{{ route('sitemaps.issues', $sitemap) }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="form-label">Severity</label>
                <select name="severity" class="form-select">
                    <option value="">All</option>
                    <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical</option>
                    <option value="warning" {{ request('severity') === 'warning' ? 'selected' : '' }}>Warning</option>
                    <option value="info" {{ request('severity') === 'info' ? 'selected' : '' }}>Info</option>
                </select>
            </div>
            <div>
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    <option value="">All types</option>
                    @foreach($issueTypes as $type)
                        <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ str_replace('_', ' ', ucfirst($type)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="open" {{ request('status', 'open') === 'open' ? 'selected' : '' }}>Open</option>
                    <option value="fixed" {{ request('status') === 'fixed' ? 'selected' : '' }}>Fixed</option>
                    <option value="ignored" {{ request('status') === 'ignored' ? 'selected' : '' }}>Ignored</option>
                    <option value="" {{ request('status') === '' ? 'selected' : '' }}>All</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
        </form>
    </div>

    {{-- Issues --}}
    <div class="space-y-3">
        @forelse($issues as $issue)
            <div class="card p-4">
                <div class="flex items-start justify-between">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="badge flex-shrink-0 mt-0.5 {{ match($issue->severity) {
                            'critical' => 'badge-danger',
                            'warning' => 'badge-warning',
                            default => 'badge-info',
                        } }}">{{ ucfirst($issue->severity) }}</span>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900">{{ $issue->title }}</p>
                            @if($issue->description)
                                <p class="text-xs text-gray-500 mt-1">{{ $issue->description }}</p>
                            @endif
                            @if($issue->affected_url)
                                <a href="{{ $issue->affected_url }}" target="_blank" class="text-xs text-indigo-600 hover:text-indigo-800 truncate block mt-1 max-w-lg">{{ Str::limit($issue->affected_url, 80) }}</a>
                            @endif
                            @if($issue->recommendation)
                                <div class="mt-2 px-3 py-2 bg-blue-50 rounded-lg border border-blue-100">
                                    <p class="text-xs text-blue-700"><span class="font-medium">Fix:</span> {{ $issue->recommendation }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                    @if($issue->status === 'open')
                        <div class="flex items-center gap-1 flex-shrink-0 ml-4">
                            <form method="POST" action="{{ route('sitemaps.updateIssue', [$sitemap, $issue]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="fixed">
                                <button type="submit" class="btn btn-xs badge-success">Fixed</button>
                            </form>
                            <form method="POST" action="{{ route('sitemaps.updateIssue', [$sitemap, $issue]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="ignored">
                                <button type="submit" class="btn btn-xs btn-ghost">Ignore</button>
                            </form>
                        </div>
                    @else
                        <span class="badge {{ $issue->status === 'fixed' ? 'badge-success' : 'badge-neutral' }}">{{ ucfirst($issue->status) }}</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="card">
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="empty-state-title">No issues found</h3>
                    <p class="empty-state-text">No issues found matching your filters.</p>
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $issues->links() }}</div>
@endsection
