@extends('layouts.app')
@section('title', 'Monitors — ' . $redirect->name)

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
        <a href="{{ route('redirects.chains', $redirect) }}" class="tab-link">Chains</a>
        <a href="{{ route('redirects.import', $redirect) }}" class="tab-link">Import</a>
        <a href="{{ route('redirects.monitors', $redirect) }}" class="tab-link active">Monitors</a>
    </div>

    {{-- Add Monitor Form --}}
    <div class="card p-5 mb-6">
        <h3 class="text-sm font-semibold text-gray-900 mb-4">Add Redirect Monitor</h3>
        <form method="POST" action="{{ route('redirects.monitors.store', $redirect) }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-[200px]">
                <label for="url" class="form-label">URL to Monitor</label>
                <input type="url" name="url" id="url" required
                       class="form-input"
                       placeholder="https://example.com/old-page" value="{{ old('url') }}">
                @error('url') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="w-40">
                <label for="expected_status" class="form-label">Expected Status</label>
                <select name="expected_status" id="expected_status" class="form-select">
                    <option value="301" {{ old('expected_status') == '301' ? 'selected' : '' }}>301 Permanent</option>
                    <option value="302" {{ old('expected_status') == '302' ? 'selected' : '' }}>302 Temporary</option>
                    <option value="307" {{ old('expected_status') == '307' ? 'selected' : '' }}>307 Temp Redirect</option>
                    <option value="308" {{ old('expected_status') == '308' ? 'selected' : '' }}>308 Perm Redirect</option>
                </select>
            </div>
            <div class="flex-1 min-w-[200px]">
                <label for="expected_target" class="form-label">Expected Target</label>
                <input type="text" name="expected_target" id="expected_target" required
                       class="form-input"
                       placeholder="https://example.com/new-page" value="{{ old('expected_target') }}">
                @error('expected_target') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn btn-primary">
                Add Monitor
            </button>
        </form>
    </div>

    {{-- Monitors Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/60">
                        <th class="th text-left">URL</th>
                        <th class="th text-center">Expected Status</th>
                        <th class="th text-left">Expected Target</th>
                        <th class="th text-center">Actual Status</th>
                        <th class="th text-left">Actual Target</th>
                        <th class="th text-center">Health</th>
                        <th class="th text-center">Checked</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($monitors as $monitor)
                        <tr class="table-row">
                            <td class="td">
                                <p class="text-sm text-gray-900 truncate max-w-[200px]" title="{{ $monitor->url }}">{{ $monitor->url }}</p>
                            </td>
                            <td class="td text-center">
                                <span class="badge badge-info">{{ $monitor->expected_status }}</span>
                            </td>
                            <td class="td">
                                <p class="text-sm text-gray-500 truncate max-w-[180px]" title="{{ $monitor->expected_target }}">{{ $monitor->expected_target }}</p>
                            </td>
                            <td class="td text-center">
                                @if($monitor->actual_status)
                                    <span class="badge {{ $monitor->actual_status === $monitor->expected_status ? 'badge-success' : 'badge-danger' }}">{{ $monitor->actual_status }}</span>
                                @else
                                    <span class="badge badge-neutral">N/A</span>
                                @endif
                            </td>
                            <td class="td">
                                <p class="text-sm text-gray-500 truncate max-w-[180px]" title="{{ $monitor->actual_target }}">{{ $monitor->actual_target ?? '-' }}</p>
                            </td>
                            <td class="td text-center">
                                @if($monitor->last_checked_at === null)
                                    <span class="badge badge-neutral">Pending</span>
                                @elseif($monitor->is_healthy)
                                    <span class="inline-flex items-center gap-1 text-emerald-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <span class="text-xs font-medium">Healthy</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-red-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        <span class="text-xs font-medium">Unhealthy</span>
                                    </span>
                                @endif
                            </td>
                            <td class="td text-center text-xs text-gray-400">
                                {{ $monitor->last_checked_at ? $monitor->last_checked_at->diffForHumans() : 'Never' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="td py-8 text-center text-sm text-gray-500">No monitors configured. Add one above to start monitoring your critical redirects.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
