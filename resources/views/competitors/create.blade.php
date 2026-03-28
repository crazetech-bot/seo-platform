@extends('layouts.app')

@section('title', 'New Competitor Project')

@section('content')
<div class="mb-6">
    <a href="{{ route('competitors.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Projects
    </a>
    <h1 class="page-title mt-3">New Competitor Project</h1>
    <p class="page-subtitle">Set up a new competitive analysis project</p>
</div>

<form method="POST" action="{{ route('competitors.store') }}" x-data="competitorForm()">
    @csrf

    <div class="card p-6 mb-6">
        <h2 class="text-sm font-semibold text-gray-700 mb-4">Project Details</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="form-label">Project Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                    placeholder="e.g., Main Competitor Analysis"
                    class="form-input w-full">
                @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label">Your Domain</label>
                <input type="text" name="my_domain" value="{{ old('my_domain') }}" required
                    placeholder="e.g., example.com"
                    class="form-input w-full">
                @error('my_domain') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="card p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-gray-700">Competitors</h2>
            <span class="text-xs text-gray-400" x-text="competitors.length + '/10'"></span>
        </div>

        <template x-for="(comp, idx) in competitors" :key="idx">
            <div class="flex items-center gap-3 mb-3">
                <div class="flex-1">
                    <input type="text" :name="'competitors['+idx+'][domain]'" x-model="comp.domain" required
                        placeholder="competitor.com"
                        class="form-input w-full">
                </div>
                <div class="w-48">
                    <input type="text" :name="'competitors['+idx+'][label]'" x-model="comp.label"
                        placeholder="Label (optional)"
                        class="form-input w-full">
                </div>
                <button type="button" @click="removeCompetitor(idx)" x-show="competitors.length > 1"
                    class="p-2 text-gray-400 hover:text-rose-500 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </div>
        </template>

        <button type="button" @click="addCompetitor()" x-show="competitors.length < 10"
            class="inline-flex items-center gap-2 text-sm text-indigo-600 hover:text-indigo-500 font-medium mt-1">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Competitor
        </button>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
            Create & Start Analysis
        </button>
        <a href="{{ route('competitors.index') }}" class="btn btn-ghost">Cancel</a>
    </div>
</form>

@push('scripts')
<script>
function competitorForm() {
    return {
        competitors: [{ domain: '', label: '' }],
        addCompetitor() {
            if (this.competitors.length < 10) {
                this.competitors.push({ domain: '', label: '' });
            }
        },
        removeCompetitor(idx) {
            this.competitors.splice(idx, 1);
        }
    }
}
</script>
@endpush
@endsection
