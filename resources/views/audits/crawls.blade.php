@extends('layouts.app')

@section('title', 'Site Audits — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Site Audit</h1>
        <p class="page-subtitle">{{ $project->domain }} — crawl and audit your site</p>
    </div>
</div>

{{-- Start New Crawl --}}
<div class="card p-6 mb-6" x-data="{ crawlType: 'full', showAdvanced: false }">
    <div class="flex items-center gap-2.5 mb-5">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-50">
            <svg class="h-[18px] w-[18px] text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
        <h2 class="text-base font-semibold text-gray-900">Start New Audit</h2>
    </div>

    <form method="POST" action="{{ route('projects.audits.start-crawl', $project) }}">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
            <div>
                <label class="form-label">Crawl Type</label>
                <select name="crawl_type" x-model="crawlType" class="form-select w-full">
                    <option value="full">Full Site Crawl</option>
                    <option value="single_page">Single Page</option>
                </select>
            </div>
            <div x-show="crawlType === 'single_page'" x-transition>
                <label class="form-label">URL to Audit</label>
                <input type="url" name="url" placeholder="https://example.com/page" class="form-input">
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Start Crawl
                </button>
            </div>
        </div>

        <div class="mt-3">
            <button type="button" @click="showAdvanced = !showAdvanced" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 transition-colors flex items-center gap-1">
                <svg class="h-3.5 w-3.5 transition-transform" :class="showAdvanced ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                Advanced Options
            </button>
        </div>
        <div x-show="showAdvanced" x-transition class="grid grid-cols-2 gap-4 mt-3">
            <div>
                <label class="form-label">Max Pages</label>
                <input type="number" name="max_pages" value="100" min="1" max="500" class="form-input">
            </div>
            <div>
                <label class="form-label">Max Depth</label>
                <input type="number" name="max_depth" value="5" min="1" max="10" class="form-input">
            </div>
        </div>
    </form>
</div>

{{-- Crawl History --}}
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-2">
        <svg class="h-[18px] w-[18px] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <h2 class="text-sm font-semibold text-gray-700">Crawl History</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Type</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Pages</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Avg Score</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Issues</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($crawls as $crawl)
                <tr class="table-row">
                    <td class="px-4 py-3 text-sm text-gray-700">{{ $crawl->created_at->format('M d, Y H:i') }}</td>
                    <td class="px-4 py-3">
                        <span class="badge {{ $crawl->crawl_type === 'full' ? 'bg-violet-100 text-violet-700' : 'bg-blue-100 text-blue-700' }}">
                            {{ ucfirst(str_replace('_', ' ', $crawl->crawl_type)) }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        @php
                            $statusStyles = [
                                'completed' => 'bg-emerald-100 text-emerald-700',
                                'running' => 'bg-amber-100 text-amber-700',
                                'pending' => 'bg-gray-100 text-gray-600',
                                'failed' => 'bg-rose-100 text-rose-700',
                                'cancelled' => 'bg-gray-100 text-gray-500',
                            ];
                        @endphp
                        <span class="badge {{ $statusStyles[$crawl->status] ?? 'bg-gray-100' }}">
                            @if($crawl->status === 'running')
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse mr-1"></span>
                            @endif
                            {{ ucfirst($crawl->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center text-sm text-gray-600 tabular-nums">{{ $crawl->pages_crawled }} / {{ $crawl->pages_discovered }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($crawl->avg_seo_score)
                            <span class="text-sm font-bold {{ $crawl->avg_seo_score >= 80 ? 'text-emerald-600' : ($crawl->avg_seo_score >= 60 ? 'text-amber-600' : 'text-rose-600') }}">
                                {{ number_format($crawl->avg_seo_score, 1) }}
                            </span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center text-sm text-gray-600 tabular-nums">{{ $crawl->total_issues }}</td>
                    <td class="px-4 py-3 text-right">
                        @if($crawl->status === 'running' || $crawl->status === 'pending')
                            <a href="{{ route('projects.audits.crawl-status', [$project, $crawl]) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 transition-colors">View Progress</a>
                        @elseif($crawl->status === 'completed')
                            <a href="{{ route('projects.audits.index', $project) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 transition-colors">View Results</a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            </div>
                            <p class="empty-state-title">No crawls yet</p>
                            <p class="empty-state-text">Start your first site audit above!</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($crawls->hasPages())
    <div class="px-4 py-3 border-t border-gray-100">{{ $crawls->links() }}</div>
    @endif
</div>
@endsection
