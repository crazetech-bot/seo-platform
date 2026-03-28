@extends('layouts.app')
@section('title', 'Rules — ' . $redirect->name)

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
        <a href="{{ route('redirects.rules', $redirect) }}" class="tab-link active">Rules</a>
        <a href="{{ route('redirects.chains', $redirect) }}" class="tab-link">Chains</a>
        <a href="{{ route('redirects.import', $redirect) }}" class="tab-link">Import</a>
        <a href="{{ route('redirects.monitors', $redirect) }}" class="tab-link">Monitors</a>
    </div>

    {{-- Add Rule Form --}}
    <div class="card p-5 mb-6">
        <h3 class="text-sm font-semibold text-gray-900 mb-4">Add Redirect Rule</h3>
        <form method="POST" action="{{ route('redirects.rules.store', $redirect) }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-[200px]">
                <label for="source_url" class="form-label">Source URL</label>
                <input type="text" name="source_url" id="source_url" required
                       class="form-input"
                       placeholder="https://example.com/old-page" value="{{ old('source_url') }}">
                @error('source_url') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="flex-1 min-w-[200px]">
                <label for="target_url" class="form-label">Target URL</label>
                <input type="text" name="target_url" id="target_url" required
                       class="form-input"
                       placeholder="https://example.com/new-page" value="{{ old('target_url') }}">
                @error('target_url') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="w-32">
                <label for="status_code" class="form-label">Status Code</label>
                <select name="status_code" id="status_code" class="form-select">
                    <option value="301" {{ old('status_code') == '301' ? 'selected' : '' }}>301</option>
                    <option value="302" {{ old('status_code') == '302' ? 'selected' : '' }}>302</option>
                    <option value="307" {{ old('status_code') == '307' ? 'selected' : '' }}>307</option>
                    <option value="308" {{ old('status_code') == '308' ? 'selected' : '' }}>308</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                Add Rule
            </button>
        </form>
    </div>

    {{-- Filter Tabs --}}
    <div class="flex items-center gap-2 mb-4" x-data="{ current: '{{ request('status', 'all') }}' }">
        <a href="{{ route('redirects.rules', $redirect) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-medium {{ !request('status') ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
            All ({{ $totalCount }})
        </a>
        <a href="{{ route('redirects.rules', ['redirect' => $redirect, 'status' => 'active']) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-medium {{ request('status') === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
            Active ({{ $activeCount }})
        </a>
        <a href="{{ route('redirects.rules', ['redirect' => $redirect, 'status' => 'broken']) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-medium {{ request('status') === 'broken' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
            Broken ({{ $brokenCount }})
        </a>
        <a href="{{ route('redirects.rules', ['redirect' => $redirect, 'status' => 'redirected']) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-medium {{ request('status') === 'redirected' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
            Redirected ({{ $redirectedCount }})
        </a>
    </div>

    {{-- Rules Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/60">
                        <th class="th text-left">Source URL</th>
                        <th class="th text-left">Target URL</th>
                        <th class="th text-center">Code</th>
                        <th class="th text-center">HTTP Status</th>
                        <th class="th text-center">Response</th>
                        <th class="th text-center">Checked</th>
                        <th class="th text-center"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rules as $rule)
                        <tr class="table-row">
                            <td class="td">
                                <p class="text-sm text-gray-900 truncate max-w-[220px]" title="{{ $rule->source_url }}">{{ $rule->source_url }}</p>
                                <span class="text-[10px] text-gray-400">{{ $rule->source }}</span>
                            </td>
                            <td class="td">
                                <p class="text-sm text-gray-500 truncate max-w-[220px]" title="{{ $rule->target_url }}">{{ $rule->target_url }}</p>
                            </td>
                            <td class="td text-center">
                                <span class="badge badge-info">{{ $rule->status_code }}</span>
                            </td>
                            <td class="td text-center">
                                @if($rule->http_status === null)
                                    <span class="badge badge-neutral">Unchecked</span>
                                @elseif($rule->http_status >= 200 && $rule->http_status < 400)
                                    <span class="badge badge-success">{{ $rule->http_status }}</span>
                                @elseif($rule->http_status >= 400)
                                    <span class="badge badge-danger">{{ $rule->http_status }}</span>
                                @else
                                    <span class="badge badge-neutral">{{ $rule->http_status }}</span>
                                @endif
                            </td>
                            <td class="td text-center text-xs text-gray-500">
                                {{ $rule->response_time_ms ? $rule->response_time_ms . 'ms' : '-' }}
                            </td>
                            <td class="td text-center text-xs text-gray-400">
                                {{ $rule->last_checked_at ? $rule->last_checked_at->diffForHumans() : 'Never' }}
                            </td>
                            <td class="td text-center">
                                <form method="POST" action="{{ route('redirects.rules.destroy', [$redirect, $rule]) }}" onsubmit="return confirm('Delete this rule?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1 text-gray-400 hover:text-red-600 transition-colors" title="Delete">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="td py-8 text-center text-sm text-gray-500">No redirect rules found. Add one above or import from CSV.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($rules->hasPages())
        <div class="mt-4">
            {{ $rules->links() }}
        </div>
    @endif
@endsection
