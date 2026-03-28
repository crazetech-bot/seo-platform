@extends('layouts.app')

@section('title', 'All Backlinks — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">All Backlinks</h1>
        <p class="page-subtitle">{{ $project->domain }} — {{ $backlinks->total() }} backlinks found</p>
    </div>
    <a href="{{ route('backlinks.index', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Overview
    </a>
</div>

{{-- Add Backlink / Import --}}
<div class="card p-5 mb-6" x-data="{ tab: 'add' }">
    <div class="flex items-center gap-2.5 mb-4">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-50">
            <svg class="h-[18px] w-[18px] text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        </div>
        <h2 class="text-base font-semibold text-gray-900">Add Backlinks</h2>
    </div>

    {{-- Tab Switcher --}}
    <div class="tab-nav">
        <button @click="tab = 'add'" :class="tab === 'add' ? 'active' : ''" class="tab-link">
            Manual Entry
        </button>
        <button @click="tab = 'import'" :class="tab === 'import' ? 'active' : ''" class="tab-link">
            CSV Import
        </button>
        <button @click="tab = 'gsc'" :class="tab === 'gsc' ? 'active' : ''" class="tab-link">
            Import from GSC
        </button>
    </div>

    {{-- Manual Add Form --}}
    <form method="POST" action="{{ route('backlinks.store', $project) }}" x-show="tab === 'add'" x-transition>
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <div>
                <label class="form-label">Source URL *</label>
                <input type="url" name="source_url" required placeholder="https://example.com/page" value="{{ old('source_url') }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Target URL *</label>
                <input type="url" name="target_url" required placeholder="https://{{ $project->domain }}/" value="{{ old('target_url', 'https://' . $project->domain . '/') }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Anchor Text</label>
                <input type="text" name="anchor_text" placeholder="click here" value="{{ old('anchor_text') }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Link Type</label>
                <select name="link_type" class="form-select">
                    <option value="dofollow">Dofollow</option>
                    <option value="nofollow">Nofollow</option>
                    <option value="ugc">UGC</option>
                    <option value="sponsored">Sponsored</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="form-label">DA (0-100)</label>
                    <input type="number" name="domain_authority" min="0" max="100" placeholder="—" value="{{ old('domain_authority') }}" class="form-input">
                </div>
                <button type="submit" class="btn btn-primary">
                    Add
                </button>
            </div>
        </div>
        @if($errors->any())
            <div class="mt-3 text-sm text-rose-600">{{ $errors->first() }}</div>
        @endif
    </form>

    {{-- CSV Import Form --}}
    <form method="POST" action="{{ route('backlinks.import', $project) }}" enctype="multipart/form-data" x-show="tab === 'import'" x-transition>
        @csrf
        <div class="flex items-end gap-4">
            <div class="flex-1">
                <label class="form-label">CSV File</label>
                <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full rounded-lg border border-gray-200 bg-gray-50/50 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-indigo-600 hover:file:bg-indigo-100 transition-all">
                <p class="text-[11px] text-gray-400 mt-1.5">Required column: <code class="bg-gray-100 px-1 rounded">source_url</code>. Optional: <code class="bg-gray-100 px-1 rounded">target_url</code>, <code class="bg-gray-100 px-1 rounded">anchor_text</code>, <code class="bg-gray-100 px-1 rounded">link_type</code>, <code class="bg-gray-100 px-1 rounded">domain_authority</code></p>
            </div>
            <button type="submit" class="btn btn-primary whitespace-nowrap">
                <svg class="h-4 w-4 inline -mt-0.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Import
            </button>
        </div>
    </form>

    {{-- GSC Import Form --}}
    <div x-show="tab === 'gsc'" x-transition>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Instructions --}}
            <div class="bg-blue-50/50 rounded-lg p-4 border border-blue-100">
                <h3 class="text-sm font-semibold text-blue-900 mb-3">How to export from Google Search Console</h3>
                <ol class="space-y-2.5 text-sm text-blue-800">
                    <li class="flex gap-2.5">
                        <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-blue-200 text-[11px] font-bold text-blue-800">1</span>
                        <span>Go to <a href="https://search.google.com/search-console" target="_blank" class="font-medium underline hover:no-underline">Google Search Console</a> and select your property</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-blue-200 text-[11px] font-bold text-blue-800">2</span>
                        <span>Click <strong>Links</strong> in the left sidebar</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-blue-200 text-[11px] font-bold text-blue-800">3</span>
                        <span>Under "External links", click <strong>More</strong> next to "Top linking sites"</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-blue-200 text-[11px] font-bold text-blue-800">4</span>
                        <span>Click <strong>Export</strong> (top right) and download as CSV</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="flex-shrink-0 flex items-center justify-center w-5 h-5 rounded-full bg-blue-200 text-[11px] font-bold text-blue-800">5</span>
                        <span>Upload the downloaded CSV file below</span>
                    </li>
                </ol>
                <p class="text-[11px] text-blue-600 mt-3">Supports both "Top linking sites" and "Top linked pages" exports from GSC. The format is auto-detected.</p>
            </div>

            {{-- Upload Form --}}
            <form method="POST" action="{{ route('backlinks.import', $project) }}" enctype="multipart/form-data" class="flex flex-col justify-center">
                @csrf
                <div class="mb-4">
                    <label class="form-label">GSC Export File (CSV)</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full rounded-lg border border-gray-200 bg-gray-50/50 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-indigo-600 hover:file:bg-indigo-100 transition-all">
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-600 mb-4 cursor-pointer">
                    <input type="checkbox" name="mark_missing_lost" value="1" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Mark backlinks not in this export as "lost"</span>
                </label>
                <button type="submit" class="btn btn-primary w-fit">
                    <svg class="h-4 w-4 inline -mt-0.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Import from GSC
                </button>
            </form>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="card p-4 mb-6" x-data="{ showFilters: {{ request()->hasAny(['status', 'link_type', 'domain', 'da_min', 'da_max']) ? 'true' : 'false' }} }">
    <div class="flex items-center justify-between">
        <button @click="showFilters = !showFilters" class="btn btn-ghost flex items-center gap-2">
            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
            Filters
            <svg class="h-3.5 w-3.5 transition-transform text-gray-400" :class="showFilters ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        @if(request()->hasAny(['status', 'link_type', 'domain', 'da_min', 'da_max']))
            <a href="{{ route('backlinks.list', $project) }}" class="text-xs text-gray-400 hover:text-gray-600 transition-colors">Clear Filters</a>
        @endif
    </div>
    <form method="GET" action="{{ route('backlinks.list', $project) }}" x-show="showFilters" x-transition class="mt-4">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="lost" {{ request('status') === 'lost' ? 'selected' : '' }}>Lost</option>
                    <option value="broken" {{ request('status') === 'broken' ? 'selected' : '' }}>Broken</option>
                </select>
            </div>
            <div>
                <label class="form-label">Link Type</label>
                <select name="link_type" class="form-select">
                    <option value="">All</option>
                    <option value="dofollow" {{ request('link_type') === 'dofollow' ? 'selected' : '' }}>Dofollow</option>
                    <option value="nofollow" {{ request('link_type') === 'nofollow' ? 'selected' : '' }}>Nofollow</option>
                    <option value="ugc" {{ request('link_type') === 'ugc' ? 'selected' : '' }}>UGC</option>
                    <option value="sponsored" {{ request('link_type') === 'sponsored' ? 'selected' : '' }}>Sponsored</option>
                </select>
            </div>
            <div>
                <label class="form-label">Domain</label>
                <input type="text" name="domain" value="{{ request('domain') }}" placeholder="Filter by domain..." class="form-input">
            </div>
            <div>
                <label class="form-label">DA Min</label>
                <input type="number" name="da_min" value="{{ request('da_min') }}" placeholder="0" min="0" max="100" class="form-input">
            </div>
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="form-label">DA Max</label>
                    <input type="number" name="da_max" value="{{ request('da_max') }}" placeholder="100" min="0" max="100" class="form-input">
                </div>
                <button type="submit" class="btn btn-primary">
                    Filter
                </button>
            </div>
        </div>
    </form>
</div>

{{-- Backlinks Table --}}
<div class="card overflow-hidden">
    @if($backlinks->count() > 0)
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="th text-left">Source</th>
                    <th class="th text-left">Anchor Text</th>
                    <th class="th text-center">Type</th>
                    <th class="th text-center">DA</th>
                    <th class="th text-center">Status</th>
                    <th class="th text-right">First Seen</th>
                    <th class="th text-center w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($backlinks as $backlink)
                <tr class="table-row">
                    <td class="td">
                        <div class="max-w-xs">
                            <p class="text-sm font-medium text-gray-900 truncate">{{ $backlink->source_domain }}</p>
                            <p class="text-[11px] text-gray-400 truncate mt-0.5">{{ $backlink->source_url }}</p>
                        </div>
                    </td>
                    <td class="td">
                        <span class="text-sm text-gray-700 truncate block max-w-[200px]">{{ $backlink->anchor_text ?: '—' }}</span>
                    </td>
                    <td class="td text-center">
                        @php
                            $typeColor = match($backlink->link_type) {
                                'dofollow' => 'badge-info',
                                'nofollow' => 'badge-neutral',
                                'ugc' => 'badge-warning',
                                'sponsored' => 'badge-warning',
                                default => 'badge-neutral',
                            };
                        @endphp
                        <span class="badge {{ $typeColor }}">{{ $backlink->getLinkTypeLabel() }}</span>
                    </td>
                    <td class="td text-center">
                        @if($backlink->domain_authority !== null)
                            <span class="badge {{ $backlink->domain_authority >= 50 ? 'badge-success' : ($backlink->domain_authority >= 30 ? 'badge-warning' : 'badge-neutral') }}">
                                {{ $backlink->domain_authority }}
                            </span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="td text-center">
                        @php
                            $statusColor = match($backlink->status) {
                                'active' => 'badge-success',
                                'lost' => 'badge-danger',
                                'broken' => 'badge-warning',
                                default => 'badge-neutral',
                            };
                        @endphp
                        <span class="badge {{ $statusColor }}">{{ $backlink->getStatusLabel() }}</span>
                    </td>
                    <td class="td text-right text-sm text-gray-500 tabular-nums">
                        {{ $backlink->first_seen_at?->format('M d, Y') ?? '—' }}
                    </td>
                    <td class="td text-center">
                        <form method="POST" action="{{ route('backlinks.destroy', [$project, $backlink]) }}" onsubmit="return confirm('Remove this backlink?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-ghost btn-icon btn-xs text-gray-300 hover:text-rose-500" title="Remove">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($backlinks->hasPages())
    <div class="px-4 py-3 border-t border-gray-100">{{ $backlinks->links() }}</div>
    @endif
    @else
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
        </div>
        <p class="empty-state-title">No backlinks found</p>
        <p class="empty-state-text">Use the form above to add backlinks manually or import a CSV.</p>
    </div>
    @endif
</div>
@endsection
