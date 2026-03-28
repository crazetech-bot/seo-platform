@extends('layouts.app')

@section('title', 'Generated Schemas — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('schema.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Project
    </a>
    <h1 class="page-title mt-3">Generated Schemas</h1>
    <p class="page-subtitle">{{ $project->domain }} — {{ $generated->total() }} schemas generated</p>
</div>

<div class="card overflow-hidden">
    @if($generated->count() > 0)
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="th text-left">Page URL</th>
                    <th class="th text-center">Schema Type</th>
                    <th class="th text-center">Status</th>
                    <th class="th text-right">Created</th>
                    <th class="th text-center w-20"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($generated as $schema)
                <tr class="table-row">
                    <td class="td">
                        <span class="text-sm text-gray-900 truncate block max-w-xs" title="{{ $schema->page_url }}">{{ Str::limit($schema->page_url, 60) }}</span>
                    </td>
                    <td class="td text-center">
                        <span class="badge badge-info">{{ $schema->schema_type }}</span>
                    </td>
                    <td class="td text-center">
                        @php
                            $statusBadge = match($schema->status) {
                                'draft' => 'badge-neutral',
                                'ready' => 'badge-info',
                                'deployed' => 'badge-success',
                                'archived' => 'badge-neutral',
                                default => 'badge-neutral',
                            };
                        @endphp
                        <span class="badge {{ $statusBadge }}">{{ ucfirst($schema->status) }}</span>
                    </td>
                    <td class="td text-right text-sm text-gray-500 tabular-nums">
                        {{ $schema->created_at->format('M d, Y') }}
                    </td>
                    <td class="td text-center">
                        <a href="{{ route('schema.generated.show', [$project, $schema]) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">View &rarr;</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($generated->hasPages())
    <div class="px-4 py-3 border-t border-gray-100">{{ $generated->links() }}</div>
    @endif
    @else
    <div class="empty-state">
        <svg class="empty-state-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5"/></svg>
        <h3 class="empty-state-title">No generated schemas yet</h3>
        <p class="empty-state-text">Generate schemas from the project page or use a template.</p>
    </div>
    @endif
</div>
@endsection
