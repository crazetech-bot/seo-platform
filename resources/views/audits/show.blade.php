@extends('layouts.app')

@section('title', 'Page Audit — ' . ($audit->title ?? $audit->url))

@section('content')
<div class="mb-6">
    <a href="{{ route('projects.audits.index', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Results
    </a>
</div>

{{-- Page Header --}}
<div class="card p-6 mb-6">
    <div class="flex items-start justify-between">
        <div class="flex-1 min-w-0 mr-6">
            <h1 class="text-lg font-bold text-gray-900 truncate">{{ $audit->title ?? 'No Title' }}</h1>
            <a href="{{ $audit->url }}" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-700 truncate block mt-1 transition-colors">{{ $audit->url }}</a>
            <p class="text-xs text-gray-400 mt-1.5">Last audited: {{ $audit->audited_at?->diffForHumans() }}</p>
        </div>
        <div class="text-center flex-shrink-0">
            <div class="w-20 h-20 rounded-2xl flex items-center justify-center text-2xl font-extrabold
                {{ $audit->getGradeColor() === 'green' ? 'bg-emerald-50 text-emerald-600 ring-2 ring-emerald-200' :
                   ($audit->getGradeColor() === 'red' ? 'bg-rose-50 text-rose-600 ring-2 ring-rose-200' : 'bg-amber-50 text-amber-600 ring-2 ring-amber-200') }}">
                {{ number_format($audit->seo_score, 0) }}
            </div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-2">SEO Score</div>
        </div>
    </div>

    {{-- Score Breakdown --}}
    <div class="grid grid-cols-3 gap-4 mt-6 pt-5 border-t border-gray-100">
        <div class="text-center">
            <div class="text-lg font-bold {{ ($audit->seo_score ?? 0) >= 80 ? 'text-emerald-600' : (($audit->seo_score ?? 0) >= 60 ? 'text-amber-600' : 'text-rose-600') }}">{{ number_format($audit->seo_score, 1) }}</div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Overall SEO</div>
        </div>
        <div class="text-center">
            <div class="text-lg font-bold {{ ($audit->content_score ?? 0) >= 80 ? 'text-emerald-600' : (($audit->content_score ?? 0) >= 60 ? 'text-amber-600' : 'text-rose-600') }}">{{ number_format($audit->content_score, 1) }}</div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Content</div>
        </div>
        <div class="text-center">
            <div class="text-lg font-bold {{ ($audit->technical_score ?? 0) >= 80 ? 'text-emerald-600' : (($audit->technical_score ?? 0) >= 60 ? 'text-amber-600' : 'text-rose-600') }}">{{ number_format($audit->technical_score, 1) }}</div>
            <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Technical</div>
        </div>
    </div>
</div>

{{-- Quick Stats --}}
<div class="grid grid-cols-2 md:grid-cols-6 gap-3 mb-6">
    <div class="stat-card text-center">
        <div class="text-sm font-bold text-gray-800 tabular-nums">{{ $audit->word_count }}</div>
        <div class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Words</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-sm font-bold text-gray-800 tabular-nums">{{ count($audit->h1_tags ?? []) }}</div>
        <div class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">H1 Tags</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-sm font-bold text-gray-800 tabular-nums">{{ $audit->total_images }}</div>
        <div class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Images</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-sm font-bold text-gray-800 tabular-nums">{{ $audit->internal_links_count }}</div>
        <div class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Int. Links</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-sm font-bold tabular-nums {{ ($audit->response_time_ms ?? 0) > 2000 ? 'text-rose-600' : (($audit->response_time_ms ?? 0) > 1000 ? 'text-amber-600' : 'text-emerald-600') }}">{{ $audit->response_time_ms }}ms</div>
        <div class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Response</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-sm font-bold text-gray-800 tabular-nums">{{ $audit->http_status }}</div>
        <div class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">HTTP Status</div>
    </div>
</div>

{{-- SEO Elements --}}
<div class="card p-6 mb-6">
    <h2 class="text-base font-semibold text-gray-900 mb-5">SEO Elements</h2>
    <div class="space-y-4">
        <div>
            <label class="form-label">Title <span class="text-gray-400 normal-case">({{ $audit->title_length }} chars)</span></label>
            <div class="p-3 bg-gray-50 rounded-lg text-sm border border-gray-100 {{ $audit->title ? 'text-gray-900' : 'text-rose-500 italic' }}">
                {{ $audit->title ?? 'Missing' }}
            </div>
        </div>
        <div>
            <label class="form-label">Meta Description <span class="text-gray-400 normal-case">({{ $audit->meta_description_length }} chars)</span></label>
            <div class="p-3 bg-gray-50 rounded-lg text-sm border border-gray-100 {{ $audit->meta_description ? 'text-gray-900' : 'text-rose-500 italic' }}">
                {{ $audit->meta_description ?? 'Missing' }}
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="form-label">Canonical URL</label>
                <div class="p-3 bg-gray-50 rounded-lg text-sm border border-gray-100 truncate {{ $audit->canonical_url ? '' : 'text-amber-600 italic' }}">
                    {{ $audit->canonical_url ?? 'Not set' }}
                </div>
            </div>
            <div>
                <label class="form-label">Robots Meta</label>
                <div class="p-3 bg-gray-50 rounded-lg text-sm border border-gray-100">{{ $audit->robots_meta ?? 'None (default index, follow)' }}</div>
            </div>
        </div>
        <div>
            <label class="form-label">H1 Tags</label>
            @forelse($audit->h1_tags ?? [] as $h1)
                <div class="p-2.5 bg-gray-50 rounded-lg text-sm mb-1.5 border border-gray-100">{{ $h1 }}</div>
            @empty
                <div class="p-2.5 bg-rose-50 rounded-lg text-sm text-rose-600 italic border border-rose-100">No H1 found</div>
            @endforelse
        </div>
    </div>
</div>

{{-- Structured Data & Social --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
    <div class="card p-6">
        <h2 class="text-sm font-semibold text-gray-900 mb-3">Structured Data</h2>
        @if(!empty($audit->schema_types))
            <div class="flex flex-wrap gap-2">
                @foreach($audit->schema_types as $type)
                    <span class="badge bg-violet-100 text-violet-700">{{ $type }}</span>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-400 italic">No structured data found</p>
        @endif
    </div>
    <div class="card p-6">
        <h2 class="text-sm font-semibold text-gray-900 mb-3">Social Tags</h2>
        <div class="space-y-2.5 text-sm">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full {{ $audit->has_open_graph ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                <span class="text-gray-700">Open Graph: <span class="font-medium {{ $audit->has_open_graph ? 'text-emerald-600' : 'text-rose-600' }}">{{ $audit->has_open_graph ? 'Present' : 'Missing' }}</span></span>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full {{ $audit->has_twitter_cards ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                <span class="text-gray-700">Twitter Cards: <span class="font-medium {{ $audit->has_twitter_cards ? 'text-emerald-600' : 'text-rose-600' }}">{{ $audit->has_twitter_cards ? 'Present' : 'Missing' }}</span></span>
            </div>
            @if($audit->og_image)
                <div class="mt-3">
                    <img src="{{ $audit->og_image }}" alt="OG Image" class="w-full rounded-lg border border-gray-200 max-h-40 object-cover">
                </div>
            @endif
        </div>
    </div>
</div>

{{-- AI Readiness --}}
<div class="card p-6 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-sm font-semibold text-gray-900">AI Readiness</h2>
        <span class="badge {{ $aiRating === 'good' ? 'bg-emerald-100 text-emerald-700' : ($aiRating === 'needs-improvement' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
            {{ number_format($audit->ai_readiness_score ?? 0, 0) }}/100 — {{ ucfirst(str_replace('-', ' ', $aiRating)) }}
        </span>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach($aiBreakdown as $key => $signal)
        <div class="p-3 bg-gray-50 rounded-lg border border-gray-100 text-center">
            <div class="text-lg font-bold tabular-nums {{ $signal['score'] >= ($signal['max'] * 0.7) ? 'text-emerald-600' : ($signal['score'] >= ($signal['max'] * 0.4) ? 'text-amber-600' : 'text-rose-600') }}">
                {{ number_format($signal['score'], 0) }}<span class="text-xs text-gray-400">/{{ $signal['max'] }}</span>
            </div>
            <div class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">{{ $signal['label'] }}</div>
        </div>
        @endforeach
    </div>
</div>

{{-- Indexability & Redirects --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
    {{-- Indexability --}}
    <div class="card p-6">
        <h2 class="text-sm font-semibold text-gray-900 mb-3">Indexability</h2>
        <div class="flex items-center gap-2.5 mb-3">
            <span class="w-3 h-3 rounded-full {{ ($audit->is_indexable ?? true) ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
            <span class="text-sm font-medium {{ ($audit->is_indexable ?? true) ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ ($audit->is_indexable ?? true) ? 'Indexable' : 'Not Indexable' }}
            </span>
        </div>
        @if(!($audit->is_indexable ?? true))
        <p class="text-xs text-gray-500">This page may be blocked from indexing due to noindex directive, canonical mismatch, or X-Robots-Tag header.</p>
        @endif
    </div>

    {{-- Redirect Chain --}}
    <div class="card p-6">
        <h2 class="text-sm font-semibold text-gray-900 mb-3">Redirect Chain</h2>
        @if(($audit->redirect_count ?? 0) > 0)
            <div class="flex items-center gap-2 mb-3">
                <span class="badge {{ ($audit->redirect_count ?? 0) > 2 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                    {{ $audit->redirect_count }} redirect(s)
                </span>
            </div>
            <div class="space-y-1.5 text-xs">
                @foreach($audit->redirect_chain ?? [] as $hop)
                    <div class="flex items-center gap-2 p-2 bg-gray-50 rounded border border-gray-100">
                        <span class="badge bg-gray-200 text-gray-600">{{ $hop['status'] ?? '301' }}</span>
                        <span class="text-gray-600 truncate">{{ $hop['url'] ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-emerald-600 font-medium">No redirects — direct access</p>
        @endif
    </div>
</div>

{{-- Duplicate Content Warning --}}
@if(!empty($duplicates))
<div class="card p-5 mb-6 bg-rose-50 border-rose-200">
    <div class="flex items-start gap-3">
        <svg class="h-5 w-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <div>
            <h3 class="text-sm font-semibold text-rose-800">Duplicate Content Detected</h3>
            <p class="text-xs text-rose-700 mt-1">This page has identical content to {{ count($duplicates) }} other page(s):</p>
            <ul class="mt-2 space-y-1">
                @foreach(array_slice($duplicates, 0, 5) as $dupUrl)
                    <li class="text-xs text-rose-600 truncate">{{ $dupUrl }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endif

{{-- Related Keywords from Module 1 --}}
@if($keywords->count() > 0)
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-900">Ranking Keywords</h2>
        <p class="text-[11px] text-gray-400 mt-0.5">Keywords from GSC that rank for this page</p>
    </div>
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50/80 border-b border-gray-200/60">
                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Keyword</th>
                <th class="px-4 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Position</th>
                <th class="px-4 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Clicks</th>
                <th class="px-4 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Impressions</th>
                <th class="px-4 py-2.5 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Priority</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach($keywords as $kw)
            <tr class="table-row">
                <td class="px-4 py-2.5 text-sm font-medium text-gray-900">{{ $kw->keyword }}</td>
                <td class="px-4 py-2.5 text-center font-bold text-sm tabular-nums">{{ number_format($kw->avg_position, 1) }}</td>
                <td class="px-4 py-2.5 text-center text-sm tabular-nums">{{ number_format($kw->total_clicks) }}</td>
                <td class="px-4 py-2.5 text-center text-sm tabular-nums">{{ number_format($kw->total_impressions) }}</td>
                <td class="px-4 py-2.5 text-center">
                    <span class="badge text-xs font-bold {{ $kw->priority_score >= 70 ? 'bg-emerald-100 text-emerald-700' : ($kw->priority_score >= 40 ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-500') }}">
                        {{ $kw->priority_score }}
                    </span>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

{{-- Issues by Category --}}
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-900">Issues Found ({{ $audit->total_issues }})</h2>
        <div class="flex items-center gap-2">
            @if($audit->critical_issues > 0)
                <span class="badge bg-rose-100 text-rose-700 text-[11px]">{{ $audit->critical_issues }} Critical</span>
            @endif
            @if($audit->warning_issues > 0)
                <span class="badge bg-amber-100 text-amber-700 text-[11px]">{{ $audit->warning_issues }} Warnings</span>
            @endif
            @if($audit->info_issues > 0)
                <span class="badge bg-blue-100 text-blue-700 text-[11px]">{{ $audit->info_issues }} Info</span>
            @endif
        </div>
    </div>

    @forelse($issuesByCategory as $category => $issues)
        <div class="border-b border-gray-100 last:border-b-0">
            <div class="px-5 py-2.5 bg-gray-50/80">
                <h3 class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">{{ str_replace('_', ' ', $category) }}</h3>
            </div>
            @foreach($issues as $issue)
                <div class="px-5 py-4 flex items-start gap-3 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                    <span class="mt-1.5 flex-shrink-0 w-2 h-2 rounded-full {{ $issue->severity === 'critical' ? 'bg-rose-500' : ($issue->severity === 'warning' ? 'bg-amber-500' : 'bg-blue-500') }}"></span>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-sm font-medium text-gray-900">{{ $issue->title }}</h4>
                            <span class="badge flex-shrink-0 {{ $issue->severity === 'critical' ? 'bg-rose-100 text-rose-700' : ($issue->severity === 'warning' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') }}">
                                {{ ucfirst($issue->severity) }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">{{ $issue->description }}</p>
                        <div class="mt-2.5 p-3 bg-emerald-50/70 border border-emerald-100 rounded-lg text-sm text-emerald-800">
                            <span class="font-semibold">Fix:</span> {{ $issue->recommendation }}
                        </div>
                        <div class="mt-2.5 flex items-center justify-between">
                            <span class="text-[11px] text-gray-400">Impact: {{ number_format($issue->impact_score, 0) }}/100</span>
                            <form method="POST" action="{{ route('projects.audits.update-issue', [$project, $issue]) }}" class="flex items-center gap-3">
                                @csrf @method('PATCH')
                                <button type="submit" name="status" value="fixed" class="text-[11px] font-medium text-emerald-600 hover:text-emerald-700 transition-colors">Mark Fixed</button>
                                <button type="submit" name="status" value="ignored" class="text-[11px] font-medium text-gray-400 hover:text-gray-600 transition-colors">Ignore</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="empty-state">
            <div class="empty-state-icon" style="background: #ecfdf5">
                <svg class="h-6 w-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <p class="empty-state-title" style="color: #047857">No issues found — this page looks great!</p>
        </div>
    @endforelse
</div>
@endsection
