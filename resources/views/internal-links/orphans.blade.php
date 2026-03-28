@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
            <h1 class="page-title">Orphan Pages</h1>
            <p class="page-subtitle">{{ $orphans->total() }} pages with no internal links pointing to them</p>
        </div>
    </div>

    <div class="space-y-3">
        @forelse($orphans as $page)
            <div class="card p-4">
                <div class="flex items-start justify-between">
                    <div class="flex-1 min-w-0">
                        <a href="{{ $page->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium truncate block" title="{{ $page->url }}">
                            {{ parse_url($page->url, PHP_URL_PATH) ?: '/' }}
                        </a>
                        @if($page->title)
                            <p class="text-xs text-gray-500 mt-0.5">{{ $page->title }}</p>
                        @endif

                        <div class="flex items-center gap-4 mt-2 text-xs text-gray-400">
                            <span>Words: {{ number_format($page->word_count) }}</span>
                            <span>HTTP {{ $page->http_status }}</span>
                            <span>Depth: {{ $page->depth_from_homepage }}</span>
                        </div>

                        {{-- Suggestions --}}
                        @if(isset($suggestions[$page->url]) && $suggestions[$page->url]->count() > 0)
                            <div class="mt-3 bg-indigo-50 border border-indigo-100 rounded-lg p-3">
                                <p class="text-xs font-medium text-indigo-700 mb-1">Suggested links from:</p>
                                @foreach($suggestions[$page->url]->take(3) as $sugg)
                                    <div class="flex items-center gap-2 text-xs text-indigo-600 mt-1">
                                        <span class="truncate max-w-[300px]">{{ parse_url($sugg->source_url, PHP_URL_PATH) ?: '/' }}</span>
                                        @if($sugg->suggested_anchor)
                                            <span class="text-gray-400">anchor: "{{ $sugg->suggested_anchor }}"</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex-shrink-0 ml-4">
                        @php
                            $priority = $page->word_count > 500 ? 'High' : ($page->word_count > 100 ? 'Medium' : 'Low');
                            $prioColor = $priority === 'High' ? 'bg-red-100 text-red-700' : ($priority === 'Medium' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600');
                        @endphp
                        <span class="badge {{ $prioColor }}">{{ $priority }} priority</span>
                    </div>
                </div>
            </div>
        @empty
            <div class="empty-state">
                <svg class="empty-state-icon text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <h3 class="empty-state-title">No orphan pages found!</h3>
                <p class="empty-state-text">All pages have at least one internal link pointing to them.</p>
            </div>
        @endforelse
    </div>

    @if($orphans->hasPages())
        <div class="mt-4">{{ $orphans->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
