@extends('layouts.app')

@section('title', 'Content Briefs — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('content.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Dashboard
    </a>
    <div class="flex items-center justify-between mt-3">
        <div>
            <h1 class="page-title">Content Briefs</h1>
            <p class="page-subtitle">{{ $project->domain }} — {{ $briefs->count() }} briefs</p>
        </div>
        <a href="{{ route('content.briefs.create', $project) }}" class="btn btn-primary">+ New Brief</a>
    </div>
</div>

@if($briefs->isEmpty())
<div class="empty-state">
    <div class="empty-state-icon">
        <svg class="h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
    </div>
    <h2 class="empty-state-title">No briefs yet</h2>
    <p class="empty-state-text">Generate AI-powered content briefs to guide your writing.</p>
    <a href="{{ route('content.briefs.create', $project) }}" class="btn btn-primary">Generate First Brief</a>
</div>
@else
<div class="card overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50/80 border-b border-gray-200/60">
                <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Keyword</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Type</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Words</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Created</th>
                <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach($briefs as $brief)
            <tr class="table-row">
                <td class="px-4 py-3">
                    <a href="{{ route('content.briefs.show', [$project, $brief]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">{{ $brief->keyword }}</a>
                </td>
                <td class="px-4 py-3 text-center"><span class="badge bg-gray-100 text-gray-600">{{ str_replace('_', ' ', ucfirst($brief->content_type)) }}</span></td>
                <td class="px-4 py-3 text-center text-sm text-gray-600 tabular-nums">{{ number_format($brief->target_word_count ?? 0) }}</td>
                <td class="px-4 py-3 text-center"><span class="badge {{ $brief->getStatusBadge() }}">{{ ucfirst(str_replace('_', ' ', $brief->status)) }}</span></td>
                <td class="px-4 py-3 text-center text-xs text-gray-400">{{ $brief->created_at->diffForHumans() }}</td>
                <td class="px-4 py-3 text-right flex items-center justify-end gap-2">
                    <a href="{{ route('content.briefs.show', [$project, $brief]) }}" class="text-xs text-indigo-600 hover:text-indigo-800">View</a>
                    <a href="{{ route('content.briefs.export', [$project, $brief]) }}" class="text-xs text-gray-500 hover:text-gray-700">PDF</a>
                    <form method="POST" action="{{ route('content.briefs.destroy', [$project, $brief]) }}" class="inline" onsubmit="return confirm('Delete this brief?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="p-1 rounded text-gray-300 hover:text-red-500 transition-colors" title="Delete brief">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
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
