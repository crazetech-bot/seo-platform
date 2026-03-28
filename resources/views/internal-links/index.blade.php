@extends('layouts.app')
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Internal Linking Analysis</h1>
        <p class="page-subtitle">Analyze and optimize your site's internal link structure</p>
    </div>
    <a href="{{ route('internal-links.create') }}" class="btn btn-primary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        New Project
    </a>
</div>

@if($projects->isEmpty())
    <div class="empty-state">
        <svg class="empty-state-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
        <h3 class="empty-state-title">No link projects yet</h3>
        <p class="empty-state-text">Create your first project to analyze your site's internal linking structure.</p>
        <a href="{{ route('internal-links.create') }}" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Create Project
        </a>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($projects as $project)
            <div class="card p-5 hover:shadow-md">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <h3 class="font-semibold text-gray-900">{{ $project->name }}</h3>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $project->domain }}</p>
                    </div>
                    @php
                        $statusColors = [
                            'pending' => 'badge-neutral',
                            'crawling' => 'badge-info',
                            'analyzing' => 'badge-warning',
                            'complete' => 'badge-success',
                            'failed' => 'badge-danger',
                        ];
                    @endphp
                    <span class="badge {{ $statusColors[$project->status] ?? 'badge-neutral' }}">{{ ucfirst($project->status) }}</span>
                </div>

                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="text-center p-2 bg-slate-50 rounded-lg">
                        <p class="text-lg font-bold text-gray-900">{{ number_format($project->pages_count ?? 0) }}</p>
                        <p class="text-[11px] text-gray-500">Pages</p>
                    </div>
                    <div class="text-center p-2 bg-slate-50 rounded-lg">
                        <p class="text-lg font-bold text-gray-900">{{ number_format($project->links_count ?? 0) }}</p>
                        <p class="text-[11px] text-gray-500">Links</p>
                    </div>
                    <div class="text-center p-2 bg-slate-50 rounded-lg">
                        <p class="text-lg font-bold {{ ($project->issues_count ?? 0) > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($project->issues_count ?? 0) }}</p>
                        <p class="text-[11px] text-gray-500">Issues</p>
                    </div>
                    <div class="text-center p-2 bg-slate-50 rounded-lg">
                        <p class="text-lg font-bold text-indigo-600">{{ number_format($project->opportunities_count ?? 0) }}</p>
                        <p class="text-[11px] text-gray-500">Opportunities</p>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-[11px] text-gray-400">
                        @if($project->last_crawled_at)
                            Last crawled {{ $project->last_crawled_at->diffForHumans() }}
                        @else
                            Not crawled yet
                        @endif
                    </span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('internal-links.show', $project) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">View &rarr;</a>
                        <form method="POST" action="{{ route('internal-links.destroy', $project) }}" onsubmit="return confirm('Delete project &quot;{{ $project->name }}&quot; and all its data?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-gray-400 hover:text-red-500 transition-colors">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
