@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.audit.index', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Audit Overview</a>
            <h1 class="page-title">All Audit Issues</h1>
            <p class="page-subtitle">{{ $issues->total() }} issues found</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-4 mb-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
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
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    {{-- Issues Table --}}
    <div class="card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80">
                <tr>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Issue</th>
                    <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Severity</th>
                    <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Impact</th>
                    <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Recommendation</th>
                    <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($issues as $issue)
                    <tr class="table-row">
                        <td class="px-4 py-3">
                            <p class="text-sm text-gray-900 font-medium">{{ $issue->description }}</p>
                            <p class="text-xs text-gray-400">{{ $issue->issue_type }} &middot; {{ $issue->category ?? 'General' }}</p>
                        </td>
                        <td class="text-center px-3 py-3">
                            @php
                                $sevColors = [
                                    'critical' => 'badge-danger',
                                    'warning' => 'badge-warning',
                                    'info' => 'badge-info',
                                ];
                            @endphp
                            <span class="badge {{ $sevColors[$issue->severity] ?? 'badge-neutral' }}">{{ ucfirst($issue->severity) }}</span>
                        </td>
                        <td class="text-center px-3 py-3">
                            @if($issue->score_impact)
                                <span class="text-sm font-semibold text-red-600">-{{ $issue->score_impact }}</span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-sm text-gray-600 max-w-sm">{{ Str::limit($issue->recommendation, 150) }}</td>
                        <td class="text-center px-3 py-3">
                            <div class="flex items-center justify-center gap-2">
                                @if($issue->status === 'open')
                                    <form method="POST" action="{{ route('local-seo.audit.update', [$project, $issue]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="fixed">
                                        <button type="submit" class="text-xs text-emerald-600 hover:text-emerald-800 font-medium">Fix</button>
                                    </form>
                                    <form method="POST" action="{{ route('local-seo.audit.update', [$project, $issue]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="ignored">
                                        <button type="submit" class="text-xs text-gray-400 hover:text-gray-600 font-medium">Ignore</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('local-seo.audit.update', [$project, $issue]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="open">
                                        <button type="submit" class="text-xs text-indigo-600 hover:text-indigo-800 font-medium">Reopen</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-8 text-gray-400">No issues found</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($issues->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">{{ $issues->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection
