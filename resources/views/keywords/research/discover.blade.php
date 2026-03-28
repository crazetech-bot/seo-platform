@extends('layouts.app')

@section('title', 'AI Keyword Discovery — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">AI Keyword Discovery</h1>
        <p class="page-subtitle">{{ $project->domain }} — generate keyword ideas powered by AI</p>
    </div>
    <a href="{{ route('keyword-research.show', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back
    </a>
</div>

@if(!$aiConfigured)
<div class="empty-state">
    <div class="empty-state-icon bg-amber-100">
        <svg class="h-6 w-6 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
    </div>
    <h2 class="empty-state-title">AI Not Configured</h2>
    <p class="empty-state-text">Add <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">ANTHROPIC_API_KEY</code> to your <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">.env</code> file to enable AI keyword discovery.</p>
</div>
@else

<div x-data="keywordDiscovery()" class="space-y-6">
    {{-- Search Input --}}
    <div class="card p-5">
        <div class="flex items-end gap-4">
            <div class="form-group flex-1">
                <label class="form-label">Seed Keyword or Topic</label>
                <input type="text" x-model="seedKeyword" @keydown.enter="generate()"
                    placeholder="e.g., site audit, SEO tools, keyword research"
                    class="form-input">
            </div>
            <div class="form-group w-24">
                <label class="form-label">Count</label>
                <select x-model="count" class="form-select">
                    <option value="10">10</option>
                    <option value="20" selected>20</option>
                    <option value="30">30</option>
                </select>
            </div>
            <button @click="generate()" :disabled="loading || !seedKeyword.trim()"
                class="btn btn-primary disabled:opacity-50 disabled:cursor-not-allowed">
                <svg x-show="!loading" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
                <svg x-show="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                <span x-text="loading ? 'Analyzing...' : 'Generate Ideas'"></span>
            </button>
        </div>
    </div>

    {{-- Loading State --}}
    <template x-if="loading">
        <div class="card p-8 text-center">
            <div class="flex items-center justify-center w-12 h-12 mx-auto rounded-xl bg-violet-100 mb-3 animate-pulse">
                <svg class="h-6 w-6 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
            </div>
            <p class="text-sm font-medium text-gray-600">AI is analyzing your topic...</p>
            <p class="text-xs text-gray-400 mt-1">This usually takes 10-30 seconds</p>
        </div>
    </template>

    {{-- Error State --}}
    <template x-if="error">
        <div class="card p-5 bg-rose-50 border-rose-200">
            <p class="text-sm text-rose-700" x-text="error"></p>
        </div>
    </template>

    {{-- Results --}}
    <template x-if="ideas.length > 0 && !loading">
        <div>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-900">
                    <span x-text="ideas.length"></span> Keyword Ideas Generated
                </h2>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-500" x-text="selected.length + ' selected'"></span>
                    <form method="POST" action="{{ route('keyword-research.addKeywords', $project) }}" x-ref="addForm">
                        @csrf
                        <template x-for="(idea, idx) in selectedIdeas()" :key="idx">
                            <div>
                                <input type="hidden" :name="'keywords['+idx+'][keyword]'" :value="idea.keyword">
                                <input type="hidden" :name="'keywords['+idx+'][intent_type]'" :value="idea.estimated_intent">
                                <input type="hidden" :name="'keywords['+idx+'][suggested_content_type]'" :value="idea.suggested_content_type">
                            </div>
                        </template>
                        <button type="submit" :disabled="selected.length === 0"
                            class="btn btn-primary disabled:opacity-50">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Add Selected to Project
                        </button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <template x-for="(idea, idx) in ideas" :key="idx">
                    <div class="card p-4 cursor-pointer transition-all"
                         :class="selected.includes(idx) ? 'ring-2 ring-violet-500 bg-violet-50/30' : 'hover:border-gray-300'"
                         @click="toggleSelect(idx)">
                        <div class="flex items-start justify-between mb-2">
                            <h3 class="text-sm font-semibold text-gray-900" x-text="idea.keyword"></h3>
                            <div class="flex items-center gap-1.5">
                                <span class="badge"
                                    :class="{
                                        'bg-emerald-100 text-emerald-700': idea.priority === 'high',
                                        'bg-amber-100 text-amber-700': idea.priority === 'medium',
                                        'bg-gray-100 text-gray-600': idea.priority === 'low'
                                    }" x-text="idea.priority"></span>
                                <span class="badge"
                                    :class="{
                                        'bg-blue-100 text-blue-700': idea.estimated_intent === 'informational',
                                        'bg-gray-100 text-gray-700': idea.estimated_intent === 'navigational',
                                        'bg-amber-100 text-amber-700': idea.estimated_intent === 'commercial',
                                        'bg-emerald-100 text-emerald-700': idea.estimated_intent === 'transactional'
                                    }" x-text="idea.estimated_intent"></span>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mb-2" x-text="idea.why_you_can_win"></p>
                        <div class="flex items-center gap-2">
                            <span class="badge bg-violet-100 text-violet-700" x-text="idea.suggested_content_type?.replace('_', ' ')"></span>
                            <div class="flex-1"></div>
                            <svg x-show="selected.includes(idx)" class="h-5 w-5 text-violet-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>

@push('scripts')
<script>
function keywordDiscovery() {
    return {
        seedKeyword: '',
        count: 20,
        ideas: [],
        selected: [],
        loading: false,
        error: null,

        async generate() {
            if (!this.seedKeyword.trim() || this.loading) return;

            this.loading = true;
            this.error = null;
            this.ideas = [];
            this.selected = [];

            try {
                const res = await fetch('{{ route("keyword-research.runDiscover", $project) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        seed_keyword: this.seedKeyword,
                        count: parseInt(this.count),
                    })
                });

                const data = await res.json();

                if (!res.ok) {
                    this.error = data.error || data.message || 'Failed to generate ideas';
                    return;
                }

                this.ideas = data.ideas || [];
            } catch (e) {
                this.error = 'Network error. Please try again.';
            } finally {
                this.loading = false;
            }
        },

        toggleSelect(idx) {
            const pos = this.selected.indexOf(idx);
            if (pos === -1) {
                this.selected.push(idx);
            } else {
                this.selected.splice(pos, 1);
            }
        },

        selectedIdeas() {
            return this.selected.map(idx => this.ideas[idx]);
        }
    }
}
</script>
@endpush
@endif
@endsection
