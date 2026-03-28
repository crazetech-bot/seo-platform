@extends('layouts.app')
@section('title', 'Groups — ' . $cannibalization->name)

@section('content')
<div x-data="{ filterSeverity: '{{ request('severity', '') }}', filterStatus: '{{ request('status', '') }}' }">
    {{-- Header --}}
    <div class="page-header">
        <div>
            <a href="{{ route('cannibalization.show', $cannibalization) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $cannibalization->name }}
            </a>
            <h1 class="page-title">Cannibalization Groups</h1>
            <p class="page-subtitle">{{ $cannibalization->domain }} &middot; {{ $cannibalization->total_groups }} groups</p>
        </div>
    </div>

    {{-- Sub-navigation --}}
    <div class="tab-nav mb-6" style="border-bottom: 1px solid #e5e7eb; padding-bottom: 0;">
        <a href="{{ route('cannibalization.show', $cannibalization) }}" class="tab-link">Overview</a>
        <a href="{{ route('cannibalization.groups', $cannibalization) }}" class="tab-link active">All Groups</a>
    </div>

    {{-- Filter Tabs --}}
    <div class="mb-4 flex flex-wrap gap-2">
        {{-- Severity filters --}}
        <a href="{{ route('cannibalization.groups', $cannibalization) }}"
           class="px-3 py-1.5 text-xs font-medium rounded-full {{ !request('severity') && !request('status') ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
            All
        </a>
        @foreach(['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $key => $label)
            <a href="{{ route('cannibalization.groups', array_merge(['cannibalization' => $cannibalization->id], ['severity' => $key])) }}"
               class="px-3 py-1.5 text-xs font-medium rounded-full {{ request('severity') === $key ? match($key) {
                   'critical' => 'bg-red-100 text-red-700',
                   'high' => 'bg-orange-100 text-orange-700',
                   'medium' => 'bg-amber-100 text-amber-700',
                   'low' => 'bg-green-100 text-green-700',
               } : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                {{ $label }}
            </a>
        @endforeach

        <span class="border-l border-gray-300 mx-1"></span>

        {{-- Status filters --}}
        @foreach(['open' => 'Open', 'resolved' => 'Resolved'] as $key => $label)
            <a href="{{ route('cannibalization.groups', array_merge(['cannibalization' => $cannibalization->id], ['status' => $key])) }}"
               class="px-3 py-1.5 text-xs font-medium rounded-full {{ request('status') === $key ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Groups Table --}}
    <div class="card overflow-hidden">
        @if($groups->isEmpty())
            <div class="empty-state">
                <p class="empty-state-text">No groups match your filters.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80">
                        <tr>
                            <th class="th text-left py-3 px-4">Keyword</th>
                            <th class="th text-center py-3 px-3">URLs</th>
                            <th class="th text-right py-3 px-3">Clicks</th>
                            <th class="th text-right py-3 px-3">Impressions</th>
                            <th class="th text-right py-3 px-3">Avg Pos</th>
                            <th class="th text-center py-3 px-3">Severity</th>
                            <th class="th text-center py-3 px-3">Status</th>
                            <th class="th text-right py-3 px-4">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($groups as $group)
                            <tr class="table-row">
                                <td class="td py-3 px-4">
                                    <a href="{{ route('cannibalization.group-detail', [$cannibalization, $group]) }}" class="text-indigo-600 hover:text-indigo-800 font-medium truncate block max-w-xs" title="{{ $group->keyword }}">{{ \Illuminate\Support\Str::limit($group->keyword, 50) }}</a>
                                </td>
                                <td class="td py-3 px-3 text-center text-gray-600">{{ $group->url_count }}</td>
                                <td class="td py-3 px-3 text-right text-gray-600">{{ number_format($group->total_clicks) }}</td>
                                <td class="td py-3 px-3 text-right text-gray-600">{{ number_format($group->total_impressions) }}</td>
                                <td class="td py-3 px-3 text-right text-gray-600">{{ $group->avg_position ? number_format($group->avg_position, 1) : '-' }}</td>
                                <td class="td py-3 px-3 text-center">
                                    <span class="badge {{ match($group->severity) {
                                        'critical' => 'badge-danger',
                                        'high' => 'badge-warning',
                                        'medium' => 'badge-warning',
                                        'low' => 'badge-success',
                                        default => 'badge-neutral',
                                    } }}">{{ ucfirst($group->severity) }}</span>
                                </td>
                                <td class="td py-3 px-3 text-center">
                                    <span class="badge {{ match($group->status) {
                                        'open' => 'badge-info',
                                        'reviewing' => 'badge-warning',
                                        'resolved' => 'badge-success',
                                        'ignored' => 'badge-neutral',
                                        default => 'badge-neutral',
                                    } }}">{{ ucfirst($group->status) }}</span>
                                </td>
                                <td class="td py-3 px-4 text-right">
                                    <a href="{{ route('cannibalization.group-detail', [$cannibalization, $group]) }}" class="btn btn-ghost btn-xs">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-gray-100">
                {{ $groups->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
