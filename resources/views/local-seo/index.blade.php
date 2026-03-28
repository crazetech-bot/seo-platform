@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Local SEO</h1>
            <p class="page-subtitle">Manage your local business presence</p>
        </div>
        <a href="{{ route('local-seo.create') }}" class="btn btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Project
        </a>
    </div>

    @if($projects->isEmpty())
        <div class="empty-state">
            <svg class="empty-state-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <h3 class="empty-state-title">No projects yet</h3>
            <p class="empty-state-text">Get started by creating a Local SEO project.</p>
            <a href="{{ route('local-seo.create') }}" class="btn btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Create your first project
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($projects as $project)
                <a href="{{ route('local-seo.show', $project) }}" class="card p-5 hover:border-indigo-200">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $project->business_name }}</h3>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $project->primary_city }}{{ $project->primary_state ? ', ' . $project->primary_state : '' }}</p>
                        </div>
                        @if($project->local_seo_score !== null)
                            @php
                                $scoreColor = $project->local_seo_score >= 80 ? 'text-emerald-600' : ($project->local_seo_score >= 50 ? 'text-amber-600' : 'text-red-600');
                            @endphp
                            <span class="text-2xl font-bold {{ $scoreColor }}">{{ $project->local_seo_score }}</span>
                        @else
                            <span class="badge badge-neutral">{{ ucfirst($project->status) }}</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-3 gap-2 mt-3 pt-3 border-t border-gray-100">
                        <div class="text-center">
                            <p class="text-sm font-bold text-gray-900">{{ $project->keywords_count }}</p>
                            <p class="text-[10px] text-gray-400">Keywords</p>
                        </div>
                        <div class="text-center">
                            <p class="text-sm font-bold text-gray-900">{{ $project->citations_count }}</p>
                            <p class="text-[10px] text-gray-400">Citations</p>
                        </div>
                        <div class="text-center">
                            <p class="text-sm font-bold {{ $project->audit_issues_count > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $project->audit_issues_count }}</p>
                            <p class="text-[10px] text-gray-400">Issues</p>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
