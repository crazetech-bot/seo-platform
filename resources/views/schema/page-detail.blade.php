@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('schema.pages', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; All Pages</a>
            <h1 class="page-title mt-1">{{ $pageTitle ?: 'Page Detail' }}</h1>
            <p class="page-subtitle truncate max-w-lg" title="{{ $pageUrl }}">{{ $pageUrl }}</p>
        </div>
        <a href="{{ route('schema.generateForm', $project) }}?page_url={{ urlencode($pageUrl) }}" class="btn btn-primary">
            <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Generate Schema
        </a>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $detections->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Schemas Detected</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ $detections->where('is_valid', true)->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Valid</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $detections->where('is_valid', false)->count() > 0 ? 'text-red-600' : 'text-gray-400' }}">{{ $detections->where('is_valid', false)->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Invalid</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $issues->count() > 0 ? 'text-amber-600' : 'text-gray-400' }}">{{ $issues->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Open Issues</p>
        </div>
    </div>

    {{-- Detected Schemas --}}
    <h2 class="text-lg font-semibold text-gray-900 mb-3">Detected Schemas</h2>
    <div class="space-y-4 mb-8">
        @forelse($detections as $detection)
            <div class="card p-5">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <span class="badge bg-indigo-100 text-indigo-700 text-sm">{{ $detection->schema_type }}</span>
                        @if($detection->is_valid)
                            <span class="badge bg-emerald-100 text-emerald-700">Valid</span>
                        @else
                            <span class="badge bg-red-100 text-red-700">Invalid</span>
                        @endif
                        @if($detection->rich_result_eligible)
                            <span class="badge bg-blue-100 text-blue-700">Rich Result Eligible</span>
                        @endif
                    </div>
                    <span class="text-xs text-gray-400">{{ $detection->detected_at ? \Carbon\Carbon::parse($detection->detected_at)->diffForHumans() : '' }}</span>
                </div>

                {{-- Validation results --}}
                @if($detection->validations && $detection->validations->count())
                    <div class="mb-3">
                        <p class="text-xs font-semibold text-gray-500 uppercase mb-2">Validation Results</p>
                        <div class="space-y-1">
                            @foreach($detection->validations as $validation)
                                <div class="flex items-center gap-2 text-sm">
                                    @if($validation->status === 'pass')
                                        <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    @elseif($validation->status === 'fail')
                                        <svg class="w-4 h-4 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                    @else
                                        <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    @endif
                                    <span class="text-gray-700">{{ $validation->rule_name }}</span>
                                    @if($validation->message)
                                        <span class="text-gray-400">— {{ $validation->message }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Validation errors summary --}}
                @if($detection->validation_errors && count($detection->validation_errors) > 0)
                    <div class="mb-3">
                        <p class="text-xs font-semibold text-red-500 uppercase mb-1">Errors</p>
                        <ul class="text-sm text-red-600 list-disc list-inside">
                            @foreach($detection->validation_errors as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Raw JSON --}}
                <details class="mt-2">
                    <summary class="text-xs text-indigo-600 cursor-pointer hover:text-indigo-800 font-medium">View Raw JSON</summary>
                    <pre class="mt-2 bg-gray-900 text-green-400 text-xs p-4 rounded-lg overflow-x-auto max-h-64">{{ json_encode($detection->raw_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </details>
            </div>
        @empty
            <div class="card p-8 text-center text-gray-400">No schemas detected on this page.</div>
        @endforelse
    </div>

    {{-- Open Issues --}}
    @if($issues->count() > 0)
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Open Issues</h2>
        <div class="card overflow-hidden mb-8">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="th text-left">Issue</th>
                        <th class="th text-center">Severity</th>
                        <th class="th text-left">Recommendation</th>
                        <th class="th text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($issues as $issue)
                        <tr class="table-row">
                            <td class="td">
                                <p class="text-sm text-gray-900 font-medium">{{ $issue->description }}</p>
                                <p class="text-xs text-gray-400">{{ $issue->issue_type }} · {{ $issue->schema_type ?? 'General' }}</p>
                            </td>
                            <td class="td text-center">
                                @php
                                    $sevColors = [
                                        'critical' => 'bg-red-100 text-red-700',
                                        'warning' => 'bg-amber-100 text-amber-700',
                                        'info' => 'bg-blue-100 text-blue-700',
                                    ];
                                @endphp
                                <span class="badge {{ $sevColors[$issue->severity] ?? 'bg-gray-100 text-gray-600' }}">{{ ucfirst($issue->severity) }}</span>
                            </td>
                            <td class="td text-sm text-gray-600 max-w-xs">{{ Str::limit($issue->recommendation, 100) }}</td>
                            <td class="td text-center">
                                <form method="POST" action="{{ route('schema.updateIssue', [$project, $issue]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="fixed">
                                    <button type="submit" class="text-xs text-emerald-600 hover:text-emerald-800 font-medium">Mark Fixed</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Generated Schemas --}}
    @if($generated->count() > 0)
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Generated Schemas</h2>
        <div class="space-y-3">
            @foreach($generated as $gen)
                <div class="card p-4 flex items-center justify-between">
                    <div>
                        <span class="badge bg-indigo-100 text-indigo-700">{{ $gen->schema_type }}</span>
                        @php
                            $statusColors = [
                                'draft' => 'bg-gray-100 text-gray-600',
                                'ready' => 'bg-blue-100 text-blue-700',
                                'deployed' => 'bg-emerald-100 text-emerald-700',
                                'archived' => 'bg-gray-100 text-gray-400',
                            ];
                        @endphp
                        <span class="badge {{ $statusColors[$gen->status] ?? 'bg-gray-100 text-gray-600' }} ml-1">{{ ucfirst($gen->status) }}</span>
                        <span class="text-xs text-gray-400 ml-2">{{ $gen->created_at->diffForHumans() }}</span>
                    </div>
                    <a href="{{ route('schema.generated.show', [$project, $gen]) }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">View &rarr;</a>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
