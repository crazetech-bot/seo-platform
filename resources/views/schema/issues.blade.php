@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('schema.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title mt-1">Issues</h1>
        </div>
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
                <option value="missing_schema" {{ request('type') === 'missing_schema' ? 'selected' : '' }}>Missing Schema</option>
                <option value="invalid_json" {{ request('type') === 'invalid_json' ? 'selected' : '' }}>Invalid JSON</option>
                <option value="missing_required_field" {{ request('type') === 'missing_required_field' ? 'selected' : '' }}>Missing Required Field</option>
                <option value="duplicate_schema" {{ request('type') === 'duplicate_schema' ? 'selected' : '' }}>Duplicate Schema</option>
                <option value="deprecated_property" {{ request('type') === 'deprecated_property' ? 'selected' : '' }}>Deprecated Property</option>
                <option value="not_eligible" {{ request('type') === 'not_eligible' ? 'selected' : '' }}>Not Eligible</option>
                <option value="wrong_type" {{ request('type') === 'wrong_type' ? 'selected' : '' }}>Wrong Type</option>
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
                                $sevColors = ['critical' => 'bg-red-100 text-red-700', 'warning' => 'bg-amber-100 text-amber-700', 'info' => 'bg-blue-100 text-blue-700'];
                            @endphp
                            <span class="badge {{ $sevColors[$issue->severity] ?? '' }}">{{ ucfirst($issue->severity) }}</span>
                            <span class="text-xs text-gray-400 font-medium">{{ str_replace('_', ' ', ucfirst($issue->issue_type)) }}</span>
                            @if($issue->schema_type)
                                <span class="badge bg-indigo-100 text-indigo-700">{{ $issue->schema_type }}</span>
                            @endif
                        </div>

                        @if($issue->page_url)
                            <p class="text-xs text-gray-400 truncate max-w-md mb-1" title="{{ $issue->page_url }}">{{ $issue->page_url }}</p>
                        @endif

                        <p class="text-sm text-gray-700 mb-2">{{ $issue->description }}</p>

                        @if($issue->recommendation)
                            <div class="bg-emerald-50 border border-emerald-100 rounded-lg px-3 py-2">
                                <p class="text-xs text-emerald-700"><strong>Fix:</strong> {{ $issue->recommendation }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        @if($issue->status === 'open')
                            <form method="POST" action="{{ route('schema.updateIssue', [$project, $issue]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="fixed">
                                <button type="submit" class="btn btn-sm badge-success">Mark Fixed</button>
                            </form>
                            <form method="POST" action="{{ route('schema.updateIssue', [$project, $issue]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="ignored">
                                <button type="submit" class="btn btn-sm btn-secondary">Ignore</button>
                            </form>
                        @else
                            <span class="badge {{ $issue->status === 'fixed' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">{{ ucfirst($issue->status) }}</span>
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
