@extends('layouts.app')
@section('title', 'Chains — ' . $redirect->name)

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
    </div>

    {{-- Sub-navigation --}}
    <div class="tab-nav mb-6 border-b border-gray-200 pb-px">
        <a href="{{ route('redirects.show', $redirect) }}" class="tab-link">Overview</a>
        <a href="{{ route('redirects.rules', $redirect) }}" class="tab-link">Rules</a>
        <a href="{{ route('redirects.chains', $redirect) }}" class="tab-link active">Chains</a>
        <a href="{{ route('redirects.import', $redirect) }}" class="tab-link">Import</a>
        <a href="{{ route('redirects.monitors', $redirect) }}" class="tab-link">Monitors</a>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $chains->count() > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $chains->count() }}</p>
            <p class="text-xs text-gray-500 mt-1">Total Chains</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $loopCount > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $loopCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Loops Detected</p>
        </div>
    </div>

    {{-- Chain Cards --}}
    @forelse($chains as $chain)
        <div class="card p-5 mb-4">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="badge {{ $chain->severity === 'critical' ? 'badge-danger' : 'badge-warning' }}">
                        {{ ucfirst($chain->severity) }}
                    </span>
                    @if($chain->is_loop)
                        <span class="badge badge-danger">Loop</span>
                    @endif
                    <span class="text-xs text-gray-500">{{ $chain->chain_length }} hops</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @foreach($chain->chain_urls as $index => $url)
                    <div class="flex items-center gap-2">
                        @if($index > 0)
                            <svg class="h-4 w-4 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        @endif
                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono
                            {{ $index === 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : ($index === count($chain->chain_urls) - 1 && $chain->is_loop ? 'bg-red-50 text-red-700 border border-red-200' : ($index === count($chain->chain_urls) - 1 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-50 text-gray-700 border border-gray-200')) }}"
                            title="{{ $url }}">
                            {{ \Illuminate\Support\Str::limit($url, 60) }}
                        </span>
                    </div>
                @endforeach
            </div>

            @if($chain->final_url && !$chain->is_loop)
                <div class="mt-3 text-xs text-gray-500">
                    Final destination: <span class="font-medium text-gray-700">{{ $chain->final_url }}</span>
                    @if($chain->final_status)
                        <span class="badge {{ $chain->final_status >= 200 && $chain->final_status < 400 ? 'badge-success' : 'badge-danger' }} ml-1">{{ $chain->final_status }}</span>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <div class="card empty-state">
            <div class="empty-state-icon">
                <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
            </div>
            <h3 class="empty-state-title">No redirect chains detected</h3>
            <p class="empty-state-text">Run an analysis to detect chains and loops in your redirect rules.</p>
        </div>
    @endforelse
@endsection
