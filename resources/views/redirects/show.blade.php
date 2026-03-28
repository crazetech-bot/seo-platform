@extends('layouts.app')
@section('title', $redirect->name . ' — Redirect Manager')

@section('content')
    {{-- Header --}}
    <div class="page-header">
        <div>
            <a href="{{ route('redirects.index') }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                All Projects
            </a>
            <h1 class="page-title">{{ $redirect->name }}</h1>
            <p class="page-subtitle">{{ $redirect->domain }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <form method="POST" action="{{ route('redirects.refresh', $redirect) }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Analyze All
                </button>
            </form>
            <form method="POST" action="{{ route('redirects.destroy', $redirect) }}" onsubmit="return confirm('Delete this project and all its data?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Delete
                </button>
            </form>
        </div>
    </div>

    {{-- Status banner --}}
    @if($redirect->status === 'analyzing')
        <div class="card p-6 mb-6">
            <div class="flex items-center gap-4">
                <div class="animate-spin rounded-full h-8 w-8 border-2 border-indigo-600 border-t-transparent"></div>
                <div>
                    <p class="text-sm font-medium text-gray-900">Analysis in progress...</p>
                    <p class="text-xs text-gray-500 mt-0.5">Checking redirect rules, detecting chains, and monitoring health.</p>
                </div>
            </div>
        </div>
    @endif

    @if($redirect->status === 'failed')
        <div class="mb-5 rounded-lg bg-red-50 p-3.5 border border-red-200/60">
            <p class="text-sm text-red-700 font-medium">Analysis failed</p>
            <p class="text-sm text-red-600 mt-1">{{ $redirect->error_message }}</p>
        </div>
    @endif

    {{-- Stat Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $redirect->rules_count }}</p>
            <p class="text-xs text-gray-500 mt-1">Total Rules</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $redirect->chains_count > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $redirect->chains_count }}</p>
            <p class="text-xs text-gray-500 mt-1">Active Chains</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $redirect->loops_count > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $redirect->loops_count }}</p>
            <p class="text-xs text-gray-500 mt-1">Loops Detected</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $redirect->monitors_count > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $redirect->monitors_count }}</p>
            <p class="text-xs text-gray-500 mt-1">Monitor Alerts</p>
        </div>
    </div>

    {{-- Sub-navigation --}}
    <div class="tab-nav mb-6 border-b border-gray-200 pb-px">
        <a href="{{ route('redirects.show', $redirect) }}" class="tab-link active">Overview</a>
        <a href="{{ route('redirects.rules', $redirect) }}" class="tab-link">Rules</a>
        <a href="{{ route('redirects.chains', $redirect) }}" class="tab-link">Chains</a>
        <a href="{{ route('redirects.import', $redirect) }}" class="tab-link">Import</a>
        <a href="{{ route('redirects.monitors', $redirect) }}" class="tab-link">Monitors</a>
    </div>

    {{-- Quick Actions --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('redirects.rules', $redirect) }}" class="card p-4 hover:border-indigo-200 text-center">
            <svg class="h-6 w-6 text-indigo-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            <p class="text-sm font-medium text-gray-900">Add Rule</p>
            <p class="text-xs text-gray-500">Add manually</p>
        </a>
        <a href="{{ route('redirects.import', $redirect) }}" class="card p-4 hover:border-indigo-200 text-center">
            <svg class="h-6 w-6 text-green-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
            <p class="text-sm font-medium text-gray-900">Import CSV</p>
            <p class="text-xs text-gray-500">Bulk import</p>
        </a>
        <a href="{{ route('redirects.export', $redirect) }}" class="card p-4 hover:border-indigo-200 text-center">
            <svg class="h-6 w-6 text-purple-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12M12 16.5V3"/></svg>
            <p class="text-sm font-medium text-gray-900">Export CSV</p>
            <p class="text-xs text-gray-500">Download all</p>
        </a>
        <a href="{{ route('redirects.chains', $redirect) }}" class="card p-4 hover:border-indigo-200 text-center">
            <svg class="h-6 w-6 text-amber-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
            <p class="text-sm font-medium text-gray-900">View Chains</p>
            <p class="text-xs text-gray-500">{{ $redirect->chains_count }} detected</p>
        </a>
    </div>

    {{-- Recent Issues --}}
    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-900">Recent Broken Rules</h3>
                <a href="{{ route('redirects.rules', ['redirect' => $redirect, 'status' => 'broken']) }}" class="text-xs text-indigo-600 hover:text-indigo-800">View all</a>
            </div>
        </div>
        @if($brokenRules->isEmpty())
            <div class="p-8 text-center">
                <p class="text-sm text-gray-500">No broken redirect rules found.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-200/60">
                            <th class="th text-left">Source URL</th>
                            <th class="th text-left">Target URL</th>
                            <th class="th text-center">Expected</th>
                            <th class="th text-center">Actual</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($brokenRules as $rule)
                            <tr class="table-row">
                                <td class="td"><p class="text-sm text-gray-900 truncate max-w-xs" title="{{ $rule->source_url }}">{{ $rule->source_url }}</p></td>
                                <td class="td"><p class="text-sm text-gray-500 truncate max-w-xs" title="{{ $rule->target_url }}">{{ $rule->target_url }}</p></td>
                                <td class="td text-center"><span class="badge badge-info">{{ $rule->status_code }}</span></td>
                                <td class="td text-center">
                                    @if($rule->http_status)
                                        <span class="badge {{ $rule->http_status >= 400 ? 'badge-danger' : 'badge-neutral' }}">{{ $rule->http_status }}</span>
                                    @else
                                        <span class="badge badge-neutral">N/A</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
