@extends('layouts.app')
@section('title', $cannibalization->name . ' — Cannibalization Detector')

@section('content')
<div x-data="cannibalizationDashboard()" x-init="init()">
    {{-- Header --}}
    <div class="page-header">
        <div>
            <a href="{{ route('cannibalization.index') }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                All Projects
            </a>
            <h1 class="page-title">{{ $cannibalization->name }}</h1>
            <p class="page-subtitle">{{ $cannibalization->domain }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <form method="POST" action="{{ route('cannibalization.refresh', $cannibalization) }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Re-analyze
                </button>
            </form>
            <a href="{{ route('cannibalization.groups', $cannibalization) }}" class="btn btn-primary">
                View All Groups
            </a>
            <form method="POST" action="{{ route('cannibalization.destroy', $cannibalization) }}" onsubmit="return confirm('Delete this project and all its data?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-secondary" style="color: #dc2626; border-color: #fca5a5;">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Delete
                </button>
            </form>
        </div>
    </div>

    {{-- Analysis in progress --}}
    @if(!in_array($cannibalization->status, ['completed', 'failed']))
        <div class="card p-6 mb-6" x-show="status !== 'completed' && status !== 'failed'">
            <div class="flex items-center gap-4">
                <div class="animate-spin rounded-full h-8 w-8 border-2 border-indigo-600 border-t-transparent"></div>
                <div>
                    <p class="text-sm font-medium text-gray-900">Analysis in progress...</p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Status: <span class="font-medium text-indigo-600" x-text="status">{{ $cannibalization->status }}</span>
                        <span x-show="totalGroups > 0"> &middot; <span x-text="totalGroups">0</span> groups found</span>
                        <span x-show="totalUrls > 0"> &middot; <span x-text="totalUrls">0</span> affected URLs</span>
                    </p>
                </div>
            </div>
        </div>
    @endif

    @if($cannibalization->status === 'failed')
        <div class="mb-5 rounded-lg bg-red-50 p-3.5 border border-red-200/60">
            <p class="text-sm text-red-700 font-medium">Analysis failed</p>
            <p class="text-sm text-red-600 mt-1">{{ $cannibalization->error_message }}</p>
        </div>
    @endif

    @if($cannibalization->status === 'completed')
        {{-- Sub-navigation --}}
        <div class="tab-nav mb-6" style="border-bottom: 1px solid #e5e7eb; padding-bottom: 0;">
            <a href="{{ route('cannibalization.show', $cannibalization) }}" class="tab-link active">Overview</a>
            <a href="{{ route('cannibalization.groups', $cannibalization) }}" class="tab-link">All Groups</a>
        </div>

        {{-- Stat Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="stat-card">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Total Groups</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ $cannibalization->groups_count }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Affected URLs</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ $cannibalization->total_affected_urls }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Critical Issues</p>
                <p class="text-2xl font-bold text-red-600 mt-1">{{ $cannibalization->critical_count }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Resolved</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $cannibalization->resolved_count }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            {{-- Severity Distribution Chart --}}
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Severity Distribution</h3>
                <div class="flex items-center justify-center">
                    <canvas id="severityChart" width="220" height="220"></canvas>
                </div>
            </div>

            {{-- Top Cannibalized Keywords --}}
            <div class="card p-5 lg:col-span-2">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Top 10 Cannibalized Keywords</h3>
                @if($topGroups->isEmpty())
                    <p class="text-sm text-gray-500">No cannibalization issues detected.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-100">
                                    <th class="th text-left">Keyword</th>
                                    <th class="th text-center">URLs</th>
                                    <th class="th text-left">Severity</th>
                                    <th class="th text-right">Clicks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($topGroups as $group)
                                    <tr class="table-row">
                                        <td class="td">
                                            <a href="{{ route('cannibalization.group-detail', [$cannibalization, $group]) }}" class="text-indigo-600 hover:text-indigo-800 font-medium truncate block max-w-xs">{{ $group->keyword }}</a>
                                        </td>
                                        <td class="td text-center text-gray-600">{{ $group->url_count }}</td>
                                        <td class="td">
                                            <span class="badge {{ match($group->severity) {
                                                'critical' => 'badge-danger',
                                                'high' => 'badge-warning',
                                                'medium' => 'badge-warning',
                                                'low' => 'badge-success',
                                                default => 'badge-neutral',
                                            } }}">{{ ucfirst($group->severity) }}</span>
                                        </td>
                                        <td class="td text-right text-gray-600">{{ number_format($group->total_clicks) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

@if($cannibalization->status === 'completed')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('severityChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Critical', 'High', 'Medium', 'Low'],
                    datasets: [{
                        data: [
                            {{ $cannibalization->critical_count }},
                            {{ $cannibalization->high_count }},
                            {{ $cannibalization->medium_count }},
                            {{ $cannibalization->low_count }}
                        ],
                        backgroundColor: ['#ef4444', '#f97316', '#f59e0b', '#22c55e'],
                        borderWidth: 0,
                        hoverOffset: 4,
                    }]
                },
                options: {
                    responsive: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { padding: 16, usePointStyle: true, pointStyle: 'circle', font: { size: 12 } }
                        }
                    }
                }
            });
        }
    });
</script>
@endif

@if(!in_array($cannibalization->status, ['completed', 'failed']))
<script>
    function cannibalizationDashboard() {
        return {
            status: '{{ $cannibalization->status }}',
            totalGroups: {{ $cannibalization->total_groups }},
            totalUrls: {{ $cannibalization->total_affected_urls }},
            polling: null,
            init() {
                if (this.status !== 'completed' && this.status !== 'failed') {
                    this.polling = setInterval(() => this.poll(), 3000);
                }
            },
            async poll() {
                try {
                    const res = await fetch('{{ route("cannibalization.status", $cannibalization) }}');
                    const data = await res.json();
                    this.status = data.status;
                    this.totalGroups = data.total_groups;
                    this.totalUrls = data.total_affected_urls;
                    if (data.status === 'completed' || data.status === 'failed') {
                        clearInterval(this.polling);
                        window.location.reload();
                    }
                } catch (e) {}
            }
        };
    }
</script>
@else
<script>
    function cannibalizationDashboard() {
        return {
            status: '{{ $cannibalization->status }}',
            totalGroups: {{ $cannibalization->total_groups }},
            totalUrls: {{ $cannibalization->total_affected_urls }},
            init() {}
        };
    }
</script>
@endif
@endsection
