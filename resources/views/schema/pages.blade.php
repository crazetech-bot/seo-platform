@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('schema.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title mt-1">Pages</h1>
            <p class="page-subtitle">{{ $pages->total() }} pages with schema markup detected</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-4 mb-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search URL or title..."
                   class="form-input w-64">
            <select name="filter" class="form-select">
                <option value="">All Pages</option>
                <option value="valid" {{ request('filter') === 'valid' ? 'selected' : '' }}>Valid</option>
                <option value="invalid" {{ request('filter') === 'invalid' ? 'selected' : '' }}>Invalid</option>
                <option value="eligible" {{ request('filter') === 'eligible' ? 'selected' : '' }}>Eligible</option>
            </select>
            <select name="schema_type" class="form-select">
                <option value="">All Schema Types</option>
                @foreach($schemaTypes as $type)
                    <option value="{{ $type }}" {{ request('schema_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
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
                        <th class="th text-left">URL / Title</th>
                        <th class="th text-left">Schema Types</th>
                        <th class="th text-center">Valid</th>
                        <th class="th text-center">Invalid</th>
                        <th class="th text-center">Rich Results</th>
                        <th class="th text-center">Last Detected</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($pages as $page)
                        <tr class="table-row">
                            <td class="td">
                                <a href="{{ route('schema.page', [$project, urlencode($page->page_url)]) }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium truncate block max-w-xs" title="{{ $page->page_url }}">
                                    {{ parse_url($page->page_url, PHP_URL_PATH) ?: '/' }}
                                </a>
                                @if($page->page_title)
                                    <p class="text-xs text-gray-400 truncate max-w-xs">{{ $page->page_title }}</p>
                                @endif
                            </td>
                            <td class="td">
                                <div class="flex flex-wrap gap-1">
                                    @foreach(explode(',', $page->types) as $type)
                                        <span class="badge badge-info">{{ trim($type) }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="td text-center">
                                <span class="badge badge-success">{{ $page->valid_count }}</span>
                            </td>
                            <td class="td text-center">
                                @if($page->invalid_count > 0)
                                    <span class="badge badge-danger">{{ $page->invalid_count }}</span>
                                @else
                                    <span class="text-gray-400">0</span>
                                @endif
                            </td>
                            <td class="td text-center">
                                @if($page->eligible_count > 0)
                                    <span class="badge badge-info">{{ $page->eligible_count }}</span>
                                @else
                                    <span class="text-gray-400">0</span>
                                @endif
                            </td>
                            <td class="td text-center text-xs text-gray-500">
                                {{ $page->last_detected ? \Carbon\Carbon::parse($page->last_detected)->diffForHumans() : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-8 text-gray-400">No pages found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pages->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">{{ $pages->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection
