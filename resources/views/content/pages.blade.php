@extends('layouts.app')

@section('title', 'Analyzed Pages — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('content.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Dashboard
    </a>
    <h1 class="page-title mt-3">Analyzed Pages</h1>
    <p class="page-subtitle">{{ $project->domain }} — {{ $pages->count() }} pages analyzed</p>
</div>

{{-- Analyze URL --}}
<div class="card p-5 mb-6">
    <form method="POST" action="{{ route('content.analyze', $project) }}" class="flex gap-2">
        @csrf
        <input type="url" name="url" required class="form-input flex-1" placeholder="Enter URL to analyze...">
        <button type="submit" class="btn btn-primary">Analyze</button>
    </form>
</div>

@if($pages->isEmpty())
<div class="card p-8 text-center">
    <p class="text-sm text-gray-400">No pages analyzed yet. Add a URL above to get started.</p>
</div>
@else
<div class="card overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50/80 border-b border-gray-200/60">
                <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Page</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Words</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">SEO</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Readability</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">AI</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Overall</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Analyzed</th>
                <th class="px-4 py-3 w-10"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach($pages as $page)
            <tr class="table-row">
                <td class="px-4 py-3">
                    <a href="{{ route('content.page', [$project, $page]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800 block truncate max-w-xs">{{ $page->title ?? 'Untitled' }}</a>
                    <p class="text-xs text-gray-400 truncate max-w-xs">{{ $page->url }}</p>
                </td>
                <td class="px-4 py-3 text-center text-sm text-gray-600 tabular-nums">{{ number_format($page->word_count) }}</td>
                <td class="px-4 py-3 text-center">
                    @if($page->seo_score) <span class="badge {{ $page->seo_score >= 70 ? 'bg-emerald-100 text-emerald-700' : ($page->seo_score >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">{{ round($page->seo_score) }}</span>
                    @else <span class="text-gray-300">—</span> @endif
                </td>
                <td class="px-4 py-3 text-center">
                    @if($page->readability_score) <span class="badge {{ $page->readability_score >= 60 ? 'bg-emerald-100 text-emerald-700' : ($page->readability_score >= 40 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">{{ round($page->readability_score) }}</span>
                    @else <span class="text-gray-300">—</span> @endif
                </td>
                <td class="px-4 py-3 text-center">
                    @if($page->ai_score) <span class="badge {{ $page->ai_score >= 70 ? 'bg-emerald-100 text-emerald-700' : ($page->ai_score >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">{{ round($page->ai_score) }}</span>
                    @else <span class="text-gray-300">—</span> @endif
                </td>
                <td class="px-4 py-3 text-center">
                    @if($page->overall_score) <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg {{ $page->getScoreColor() }} text-sm font-bold">{{ round($page->overall_score) }}</span>
                    @else <span class="text-gray-300">—</span> @endif
                </td>
                <td class="px-4 py-3 text-center text-xs text-gray-400">{{ $page->last_analyzed_at?->diffForHumans() ?? 'Pending' }}</td>
                <td class="px-4 py-3 text-center">
                    <form method="POST" action="{{ route('content.pages.destroy', [$project, $page]) }}" onsubmit="return confirm('Remove this page and its analysis data?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="p-1 rounded text-gray-300 hover:text-red-500 transition-colors" title="Remove page">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
