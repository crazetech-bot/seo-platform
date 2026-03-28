@extends('layouts.app')
@section('title', 'Sitemap Analyzer')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Sitemap Analyzer</h1>
            <p class="page-subtitle">Discover, validate, and optimize your XML sitemaps</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('sitemaps.create') }}" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                New Analysis
            </a>
        </div>
    </div>

    @if($projects->isEmpty())
        <div class="card">
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <h3 class="empty-state-title">No sitemap analyses yet</h3>
                <p class="empty-state-text">Analyze your XML sitemaps to find issues and improve crawl efficiency.</p>
                <a href="{{ route('sitemaps.create') }}" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Analyze First Sitemap
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($projects as $project)
                <a href="{{ route('sitemaps.show', $project) }}" class="card p-5 block hover:border-indigo-200">
                    <div class="flex items-start justify-between mb-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-gray-900 truncate">{{ $project->name }}</h3>
                            <p class="text-xs text-gray-500 truncate mt-0.5">{{ $project->domain }}</p>
                        </div>
                        @if($project->health_score !== null)
                            <span class="flex-shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-full text-sm font-bold
                                {{ $project->health_score >= 80 ? 'bg-emerald-100 text-emerald-700' : ($project->health_score >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                {{ round($project->health_score) }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-4 text-xs text-gray-500 mb-3">
                        <span>{{ $project->urls_count ?? 0 }} URLs</span>
                        <span>{{ $project->files_count ?? 0 }} sitemaps</span>
                        @if(($project->issues_count ?? 0) > 0)
                            <span class="text-red-600 font-medium">{{ $project->issues_count }} issues</span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="badge {{ match($project->status) {
                            'completed' => 'badge-success',
                            'failed' => 'badge-danger',
                            'pending' => 'badge-neutral',
                            default => 'badge-info',
                        } }}">
                            {{ ucfirst($project->status) }}
                        </span>
                        <div class="flex items-center gap-2">
                            @if($project->last_analyzed_at)
                                <span class="text-xs text-gray-400">{{ $project->last_analyzed_at->diffForHumans() }}</span>
                            @endif
                            <form method="POST" action="{{ route('sitemaps.destroy', $project) }}" onsubmit="event.stopPropagation(); return confirm('Delete this project and all its data?');" onclick="event.preventDefault(); event.stopPropagation();">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-icon btn-xs" title="Delete" onclick="event.stopPropagation(); this.closest('form').submit();">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection
