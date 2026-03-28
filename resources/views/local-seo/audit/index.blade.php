@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->business_name }}</a>
            <h1 class="page-title">Local SEO Audit</h1>
            <p class="page-subtitle">Score breakdown by category</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('local-seo.audit.issues', $project) }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">All Issues &rarr;</a>
            <form method="POST" action="{{ route('local-seo.audit.run', $project) }}">
                @csrf
                <button type="submit" class="btn btn-primary">Run Audit</button>
            </form>
        </div>
    </div>

    {{-- Category Accordions --}}
    <div class="space-y-4" x-data="{ open: null }">
        @foreach($categories as $key => $cat)
            <div class="card overflow-hidden">
                <button @click="open = open === '{{ $key }}' ? null : '{{ $key }}'"
                        class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-gray-50/50 transition-colors">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold text-gray-900">{{ $cat['label'] }}</span>
                        <span class="badge badge-neutral">{{ $cat['max'] }} pts max</span>
                    </div>
                    <div class="flex items-center gap-3">
                        @if($cat['issues']->count() > 0)
                            <span class="badge badge-warning">{{ $cat['issues']->count() }} issues</span>
                        @else
                            <span class="badge badge-success">No issues</span>
                        @endif
                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open === '{{ $key }}' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                <div x-show="open === '{{ $key }}'" x-collapse>
                    @if($cat['issues']->count() > 0)
                        <div class="border-t border-gray-100">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50/50">
                                    <tr>
                                        <th class="text-left px-5 py-2 text-xs font-semibold text-gray-500 uppercase">Issue</th>
                                        <th class="text-center px-3 py-2 text-xs font-semibold text-gray-500 uppercase">Severity</th>
                                        <th class="text-left px-3 py-2 text-xs font-semibold text-gray-500 uppercase">Recommendation</th>
                                        <th class="text-center px-3 py-2 text-xs font-semibold text-gray-500 uppercase">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($cat['issues'] as $issue)
                                        <tr class="table-row">
                                            <td class="px-5 py-3">
                                                <p class="text-sm text-gray-900 font-medium">{{ $issue->description }}</p>
                                                <p class="text-xs text-gray-400">{{ $issue->issue_type }}</p>
                                            </td>
                                            <td class="text-center px-3 py-3">
                                                @php
                                                    $sevColors = [
                                                        'critical' => 'badge-danger',
                                                        'warning' => 'badge-warning',
                                                        'info' => 'badge-info',
                                                    ];
                                                @endphp
                                                <span class="badge {{ $sevColors[$issue->severity] ?? 'badge-neutral' }}">{{ ucfirst($issue->severity) }}</span>
                                            </td>
                                            <td class="px-3 py-3 text-sm text-gray-600 max-w-xs">{{ Str::limit($issue->recommendation, 120) }}</td>
                                            <td class="text-center px-3 py-3">
                                                <form method="POST" action="{{ route('local-seo.audit.update', [$project, $issue]) }}">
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
                    @else
                        <div class="border-t border-gray-100 px-5 py-6 text-center text-gray-400 text-sm">
                            No issues found in this category.
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
