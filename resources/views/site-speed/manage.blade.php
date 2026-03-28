@extends('layouts.app')

@section('title', 'Manage Pages — Site Speed')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Manage Monitored Pages</h1>
        <p class="page-subtitle">{{ $project->domain }} — {{ $pages->where('is_active', true)->count() }} active pages</p>
    </div>
    <a href="{{ route('site-speed.index', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Dashboard
    </a>
</div>

{{-- Add URLs Form --}}
<div class="card p-5 mb-6">
    <div class="flex items-center gap-2.5 mb-4">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-50">
            <svg class="h-[18px] w-[18px] text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        </div>
        <h2 class="text-base font-semibold text-gray-900">Add Pages to Monitor</h2>
    </div>

    <form method="POST" action="{{ route('site-speed.addPages', $project) }}">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-3">
                <label class="form-label">URLs (one per line)</label>
                <textarea name="urls" rows="4" required placeholder="https://example.com&#10;https://example.com/about&#10;https://example.com/contact" class="form-input font-mono">{{ old('urls') }}</textarea>
                <p class="text-[11px] text-gray-400 mt-1">URLs without http/https will automatically get https:// prepended.</p>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary w-full">
                    Add Pages
                </button>
            </div>
        </div>
        @if($errors->any())
            <div class="mt-3 text-sm text-rose-600">{{ $errors->first() }}</div>
        @endif
    </form>
</div>

{{-- Current Monitored Pages --}}
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="h-[18px] w-[18px] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <h2 class="text-sm font-semibold text-gray-700">Monitored Pages ({{ $pages->count() }})</h2>
        </div>
    </div>

    @if($pages->isNotEmpty())
    <form method="POST" action="{{ route('site-speed.removePages', $project) }}" id="removeForm">
        @csrf
        @method('DELETE')
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/60">
                        <th class="th w-10">
                            <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        </th>
                        <th class="th text-left">URL</th>
                        <th class="th text-center">Status</th>
                        <th class="th text-right">Last Tested</th>
                        <th class="th text-right">Added</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($pages as $page)
                    <tr class="table-row">
                        <td class="td">
                            <input type="checkbox" name="page_ids[]" value="{{ $page->id }}" class="page-cb rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        </td>
                        <td class="td">
                            <p class="font-medium text-gray-900 truncate max-w-[500px]" title="{{ $page->url }}">{{ str_replace(['https://', 'http://'], '', $page->url) }}</p>
                        </td>
                        <td class="td text-center">
                            @if($page->is_active)
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-neutral">Inactive</span>
                            @endif
                        </td>
                        <td class="td text-right text-sm text-gray-500 tabular-nums">
                            {{ $page->last_tested_at ? $page->last_tested_at->format('M d, Y H:i') : '—' }}
                        </td>
                        <td class="td text-right text-sm text-gray-500 tabular-nums">{{ $page->created_at->format('M d, Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-gray-100 flex justify-end" id="removeBar" style="display: none;">
            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Remove selected pages from monitoring? Test results will be kept.')">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Remove Selected
            </button>
        </div>
    </form>
    @else
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        </div>
        <p class="empty-state-title">No pages monitored yet</p>
        <p class="empty-state-text">Use the form above to add URLs for speed testing.</p>
    </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAll');
    const removeBar = document.getElementById('removeBar');
    if (!selectAll) return;

    const checkboxes = document.querySelectorAll('.page-cb');

    function updateRemoveBar() {
        const checked = document.querySelectorAll('.page-cb:checked').length;
        removeBar.style.display = checked > 0 ? '' : 'none';
    }

    selectAll.addEventListener('change', function() {
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateRemoveBar();
    });

    checkboxes.forEach(cb => cb.addEventListener('change', updateRemoveBar));
});
</script>
@endpush
@endsection
