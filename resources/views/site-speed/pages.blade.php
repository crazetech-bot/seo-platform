@extends('layouts.app')

@section('title', 'Page Results — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Page Speed Results</h1>
        <p class="page-subtitle">{{ $project->domain }} — {{ $results->count() }} pages tested</p>
    </div>
    <nav class="tab-nav">
        <a href="{{ route('site-speed.pages', [$project, 'strategy' => 'mobile']) }}"
           class="tab-link {{ $strategy === 'mobile' ? 'active' : '' }}">
            Mobile
        </a>
        <a href="{{ route('site-speed.pages', [$project, 'strategy' => 'desktop']) }}"
           class="tab-link {{ $strategy === 'desktop' ? 'active' : '' }}">
            Desktop
        </a>
    </nav>
</div>

@if($results->isEmpty())
    <div class="card empty-state">
        <p class="empty-state-title">No test results yet</p>
        <p class="empty-state-text mb-4">Run a speed test from the dashboard.</p>
        <a href="{{ route('site-speed.index', $project) }}" class="btn btn-ghost btn-sm">&larr; Back to Dashboard</a>
    </div>
@else
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/50 border-b border-gray-200">
                    <th class="th text-left">URL</th>
                    <th class="th text-center">Score</th>
                    <th class="th text-right">LCP</th>
                    <th class="th text-right">INP</th>
                    <th class="th text-right">CLS</th>
                    <th class="th text-right">FCP</th>
                    <th class="th text-right">TTFB</th>
                    <th class="th text-right">Last Tested</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($results as $result)
                <tr class="table-row">
                    <td class="td">
                        <a href="{{ route('site-speed.show', [$project, 'url' => urlencode($result->url), 'strategy' => $strategy]) }}"
                           class="text-indigo-600 hover:text-indigo-700 font-medium truncate block max-w-[280px]" title="{{ $result->url }}">
                            {{ str_replace(['https://', 'http://'], '', $result->url) }}
                        </a>
                    </td>
                    <td class="td text-center">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-full text-sm font-bold {{ $result->getScoreBgColor() }} {{ $result->getScoreColor() }} border">
                            {{ $result->performance_score }}
                        </span>
                    </td>
                    <td class="td text-right tabular-nums text-gray-700">{{ $result->formatLcp() }}</td>
                    <td class="td text-right tabular-nums text-gray-700">{{ $result->formatInp() }}</td>
                    <td class="td text-right tabular-nums text-gray-700">{{ $result->formatCls() }}</td>
                    <td class="td text-right tabular-nums text-gray-700">{{ $result->formatFcp() }}</td>
                    <td class="td text-right tabular-nums text-gray-700">{{ $result->formatTtfb() }}</td>
                    <td class="td text-right text-gray-400 text-xs">{{ $result->tested_at->format('M j, H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
