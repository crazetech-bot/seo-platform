@extends('layouts.app')

@section('title', 'Manage Keywords — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Manage Tracked Keywords</h1>
        <p class="page-subtitle">{{ $project->domain }} — {{ $configs->where('is_active', true)->count() }} active keywords</p>
    </div>
    <a href="{{ route('rankings.index', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Dashboard
    </a>
</div>

{{-- Add Keywords Form --}}
<div class="card p-5 mb-6" x-data="{ tab: 'manual' }">
    <div class="flex items-center gap-2.5 mb-4">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-50">
            <svg class="h-[18px] w-[18px] text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        </div>
        <h2 class="text-base font-semibold text-gray-900">Add Keywords to Track</h2>
    </div>

    {{-- Tab Switcher --}}
    <div class="flex gap-1 mb-4 bg-gray-100 rounded-lg p-0.5 w-fit">
        <button @click="tab = 'manual'" :class="tab === 'manual' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700'" class="px-3.5 py-1.5 rounded-md text-sm font-medium transition-all">
            Manual Entry
        </button>
        @if($availableKeywords->isNotEmpty())
        <button @click="tab = 'existing'" :class="tab === 'existing' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700'" class="px-3.5 py-1.5 rounded-md text-sm font-medium transition-all">
            From Keywords ({{ $availableKeywords->count() }})
        </button>
        @endif
    </div>

    {{-- Manual Entry --}}
    <form method="POST" action="{{ route('rankings.addKeywords', $project) }}" x-show="tab === 'manual'" x-transition>
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-2">
                <label class="form-label">Keywords (one per line or comma-separated)</label>
                <textarea name="keywords" rows="3" required placeholder="seo tools&#10;keyword research&#10;rank tracker" class="form-input">{{ old('keywords') }}</textarea>
            </div>
            <div>
                <label class="form-label">Search Engine</label>
                <select name="search_engine" class="form-select">
                    <option value="google">Google</option>
                    <option value="bing">Bing</option>
                </select>
                <label class="form-label mt-3">Device</label>
                <select name="device" class="form-select">
                    <option value="desktop">Desktop</option>
                    <option value="mobile">Mobile</option>
                    <option value="tablet">Tablet</option>
                </select>
            </div>
            <div>
                <label class="form-label">Country</label>
                <input type="text" name="country" value="MY" maxlength="5" class="form-input">
                <button type="submit" class="btn btn-primary mt-3 w-full">
                    Add to Tracking
                </button>
            </div>
        </div>
        @if($errors->any())
            <div class="mt-3 text-sm text-rose-600">{{ $errors->first() }}</div>
        @endif
    </form>

    {{-- From Existing Keywords --}}
    @if($availableKeywords->isNotEmpty())
    <form method="POST" action="{{ route('rankings.addKeywords', $project) }}" x-show="tab === 'existing'" x-transition>
        @csrf
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-4">
            @foreach($availableKeywords->take(20) as $kw)
            <label class="flex items-center gap-2 p-2.5 rounded-lg border border-gray-200 hover:border-indigo-300 hover:bg-indigo-50/30 transition-all cursor-pointer text-sm">
                <input type="checkbox" name="selected_keywords[]" value="{{ $kw->keyword }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                <span class="text-gray-700 truncate">{{ $kw->keyword }}</span>
            </label>
            @endforeach
        </div>
        <input type="hidden" name="keywords" id="selected-keywords-input">
        <button type="submit" onclick="this.form.keywords.value = Array.from(this.form.querySelectorAll('input[name=\'selected_keywords[]\']:checked')).map(c => c.value).join('\n')" class="btn btn-primary">
            Add Selected
        </button>
    </form>
    @endif
</div>

{{-- Current Tracked Keywords --}}
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="h-[18px] w-[18px] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <h2 class="text-sm font-semibold text-gray-700">Tracked Keywords ({{ $configs->count() }})</h2>
        </div>
    </div>

    @if($configs->isNotEmpty())
    <form method="POST" action="{{ route('rankings.removeKeywords', $project) }}" id="removeForm">
        @csrf
        @method('DELETE')
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/60">
                        <th class="th w-10">
                            <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        </th>
                        <th class="th text-left">Keyword</th>
                        <th class="th text-center">Engine</th>
                        <th class="th text-center">Device</th>
                        <th class="th text-center">Country</th>
                        <th class="th text-center">Status</th>
                        <th class="th text-right">Added</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($configs as $config)
                    <tr class="table-row">
                        <td class="td">
                            <input type="checkbox" name="config_ids[]" value="{{ $config->id }}" class="config-cb rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        </td>
                        <td class="td font-medium text-gray-900">{{ $config->keyword_text }}</td>
                        <td class="td text-center">
                            <span class="badge badge-neutral">{{ ucfirst($config->search_engine) }}</span>
                        </td>
                        <td class="td text-center text-sm text-gray-600">{{ ucfirst($config->device) }}</td>
                        <td class="td text-center text-sm text-gray-600">{{ $config->country }}</td>
                        <td class="td text-center">
                            <span class="badge badge-success">Active</span>
                        </td>
                        <td class="td text-right text-sm text-gray-500 tabular-nums">{{ $config->created_at->format('M d, Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-gray-100 flex justify-end" id="removeBar" style="display: none;">
            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Remove selected keywords from tracking?')">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Remove Selected
            </button>
        </div>
    </form>
    @else
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
        </div>
        <p class="empty-state-title">No keywords tracked yet</p>
        <p class="empty-state-text">Use the form above to add keywords.</p>
    </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAll');
    const removeBar = document.getElementById('removeBar');
    if (!selectAll) return;

    const checkboxes = document.querySelectorAll('.config-cb');

    function updateRemoveBar() {
        const checked = document.querySelectorAll('.config-cb:checked').length;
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
