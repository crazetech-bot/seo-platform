@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title">Pages</h1>
            <p class="page-subtitle">{{ $pages->total() }} pages found — sorted by link metrics</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card p-4 mb-4" x-data="{ search: '{{ request('search') }}' }">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" x-model="search" placeholder="Search URL or title..."
                   class="form-input w-64">
            <select name="filter" class="form-select">
                <option value="">All Pages</option>
                <option value="orphans" {{ request('filter') === 'orphans' ? 'selected' : '' }}>Orphans Only</option>
                <option value="sinks" {{ request('filter') === 'sinks' ? 'selected' : '' }}>Sinks Only</option>
                <option value="broken" {{ request('filter') === 'broken' ? 'selected' : '' }}>Broken Only</option>
                <option value="deep" {{ request('filter') === 'deep' ? 'selected' : '' }}>Deep Pages (>4)</option>
            </select>
            <select name="sort" class="form-select">
                <option value="inbound_links_count" {{ request('sort', 'inbound_links_count') === 'inbound_links_count' ? 'selected' : '' }}>Sort: Inbound Links</option>
                <option value="outbound_links_count" {{ request('sort') === 'outbound_links_count' ? 'selected' : '' }}>Sort: Outbound Links</option>
                <option value="page_authority_score" {{ request('sort') === 'page_authority_score' ? 'selected' : '' }}>Sort: Authority Score</option>
                <option value="depth_from_homepage" {{ request('sort') === 'depth_from_homepage' ? 'selected' : '' }}>Sort: Depth</option>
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
                        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">URL / Title</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Inbound</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Outbound</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Depth</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Authority</th>
                        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($pages as $page)
                        <tr class="table-row">
                            <td class="px-4 py-3">
                                <a href="{{ $page->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium truncate block max-w-xs" title="{{ $page->url }}">
                                    {{ parse_url($page->url, PHP_URL_PATH) ?: '/' }}
                                </a>
                                @if($page->title)
                                    <p class="text-xs text-gray-400 truncate max-w-xs">{{ $page->title }}</p>
                                @endif
                            </td>
                            <td class="text-center px-3 py-3 font-medium">{{ $page->inbound_links_count }}</td>
                            <td class="text-center px-3 py-3 font-medium">{{ $page->outbound_links_count }}</td>
                            <td class="text-center px-3 py-3">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold {{ $page->depth_from_homepage <= 3 ? 'bg-emerald-100 text-emerald-700' : ($page->depth_from_homepage <= 4 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                    {{ $page->depth_from_homepage }}
                                </span>
                            </td>
                            <td class="text-center px-3 py-3">
                                <div class="flex items-center justify-center gap-2">
                                    <div class="w-16 bg-gray-200 rounded-full h-1.5">
                                        <div class="h-1.5 rounded-full {{ $page->page_authority_score >= 70 ? 'bg-emerald-500' : ($page->page_authority_score >= 40 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $page->page_authority_score }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-500">{{ round($page->page_authority_score) }}</span>
                                </div>
                            </td>
                            <td class="text-center px-3 py-3">
                                <div class="flex items-center justify-center gap-1 flex-wrap">
                                    @if($page->is_orphan)
                                        <span class="badge badge-danger">Orphan</span>
                                    @endif
                                    @if($page->is_sink)
                                        <span class="badge badge-warning">Sink</span>
                                    @endif
                                    @if($page->http_status >= 400)
                                        <span class="badge badge-danger">{{ $page->http_status }}</span>
                                    @endif
                                    @if($page->depth_from_homepage > 4)
                                        <span class="badge badge-warning">Deep</span>
                                    @endif
                                    @if(!$page->is_orphan && !$page->is_sink && $page->http_status < 400 && $page->depth_from_homepage <= 4)
                                        <span class="badge badge-success">OK</span>
                                    @endif
                                </div>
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
