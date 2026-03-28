@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title">All Internal Links</h1>
            <p class="page-subtitle">{{ $links->total() }} links found</p>
        </div>
        <a href="{{ route('internal-links.exportLinks', $project) }}" class="btn btn-secondary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Export CSV
        </a>
    </div>

    {{-- Filters --}}
    <div class="card p-4 mb-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search anchor, source, or target..."
                   class="form-input w-64">
            <select name="filter" class="form-select">
                <option value="">All Links</option>
                <option value="broken" {{ request('filter') === 'broken' ? 'selected' : '' }}>Broken Only</option>
                <option value="nofollow" {{ request('filter') === 'nofollow' ? 'selected' : '' }}>Nofollow Only</option>
                <option value="content" {{ request('filter') === 'content' ? 'selected' : '' }}>Content Links Only</option>
            </select>
            <select name="position" class="form-select">
                <option value="">All Positions</option>
                <option value="content" {{ request('position') === 'content' ? 'selected' : '' }}>Content</option>
                <option value="nav" {{ request('position') === 'nav' ? 'selected' : '' }}>Navigation</option>
                <option value="footer" {{ request('position') === 'footer' ? 'selected' : '' }}>Footer</option>
                <option value="sidebar" {{ request('position') === 'sidebar' ? 'selected' : '' }}>Sidebar</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Source</th>
                        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Anchor Text</th>
                        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Target</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Position</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Follow</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($links as $link)
                        <tr class="table-row">
                            <td class="px-4 py-3">
                                <span class="text-sm text-gray-700 truncate block max-w-[200px]" title="{{ $link->source_url }}">{{ parse_url($link->source_url, PHP_URL_PATH) ?: '/' }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-sm text-gray-900 truncate max-w-[200px]">{{ $link->anchor_text ?: '(empty)' }}</span>
                                    @php
                                        $typeColors = ['text' => 'badge-neutral', 'image' => 'badge-info', 'button' => 'badge-info', 'nav' => 'badge-info'];
                                    @endphp
                                    <span class="badge {{ $typeColors[$link->anchor_type] ?? 'badge-neutral' }}">{{ $link->anchor_type }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                <span class="text-sm text-indigo-600 truncate block max-w-[200px]" title="{{ $link->target_url }}">{{ parse_url($link->target_url, PHP_URL_PATH) ?: '/' }}</span>
                            </td>
                            <td class="text-center px-3 py-3">
                                <span class="badge badge-neutral">{{ $link->link_position }}</span>
                            </td>
                            <td class="text-center px-3 py-3">
                                @if($link->is_follow)
                                    <span class="badge badge-success">Follow</span>
                                @else
                                    <span class="badge badge-danger">Nofollow</span>
                                @endif
                            </td>
                            <td class="text-center px-3 py-3">
                                @if($link->is_broken)
                                    <span class="badge badge-danger">{{ $link->http_status ?: 'Broken' }}</span>
                                @else
                                    <span class="badge badge-success">OK</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-8 text-gray-400">No links found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($links->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">{{ $links->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection
