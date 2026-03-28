@extends('layouts.app')

@section('title', 'Generate Content Brief — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('content.briefs.index', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Briefs
    </a>
    <h1 class="page-title mt-3">Generate Content Brief</h1>
    <p class="page-subtitle">AI-powered brief for {{ $project->domain }}</p>
</div>

@if(!$aiConfigured)
<div class="empty-state">
    <div class="empty-state-icon">
        <svg class="h-6 w-6 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
    </div>
    <h2 class="empty-state-title">AI Required</h2>
    <p class="empty-state-text">Add <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">ANTHROPIC_API_KEY</code> to your <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">.env</code> file to generate briefs.</p>
</div>
@else

<form method="POST" action="{{ route('content.briefs.store', $project) }}" x-data="{
    contentType: 'blog',
    brandVoice: '{{ $project->brand_voice }}',
    competitorUrls: [''],
    addUrl() { if (this.competitorUrls.length < 5) this.competitorUrls.push(''); },
    removeUrl(i) { this.competitorUrls.splice(i, 1); }
}">
    @csrf

    <div class="card p-6 space-y-5">
        <div>
            <label class="form-label">Target Keyword</label>
            <input type="text" name="keyword" value="{{ old('keyword', request('keyword')) }}" required class="form-input w-full" placeholder="e.g., best project management tools">
            @error('keyword') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Content Type</label>
            <input type="hidden" name="content_type" :value="contentType">
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2">
                @foreach(['blog' => 'Blog Post', 'landing_page' => 'Landing Page', 'comparison' => 'Comparison', 'faq' => 'FAQ Page', 'guide' => 'How-To Guide', 'product' => 'Product Page'] as $value => $label)
                <button type="button"
                    @click="contentType = '{{ $value }}'"
                    :class="contentType === '{{ $value }}' ? 'ring-2 ring-indigo-500 bg-indigo-50 border-indigo-300' : 'border-gray-200 hover:border-gray-300'"
                    class="p-3 rounded-lg border text-center transition-all">
                    <p class="text-sm font-medium text-gray-900">{{ $label }}</p>
                </button>
                @endforeach
            </div>
        </div>

        <div>
            <label class="form-label">Target Audience</label>
            <input type="text" name="target_audience" value="{{ old('target_audience', $project->target_audience) }}" class="form-input w-full" placeholder="Describe your target reader">
        </div>

        <div>
            <label class="form-label">Brand Voice</label>
            <input type="hidden" name="brand_voice" :value="brandVoice">
            <div class="grid grid-cols-4 gap-2">
                @foreach(['professional', 'casual', 'technical', 'friendly'] as $voice)
                <button type="button"
                    @click="brandVoice = '{{ $voice }}'"
                    :class="brandVoice === '{{ $voice }}' ? 'ring-2 ring-indigo-500 bg-indigo-50 border-indigo-300' : 'border-gray-200 hover:border-gray-300'"
                    class="p-2 rounded-lg border text-center transition-all">
                    <p class="text-sm font-medium text-gray-900">{{ ucfirst($voice) }}</p>
                </button>
                @endforeach
            </div>
        </div>

        <div>
            <label class="form-label">Target URL (optional)</label>
            <input type="url" name="target_url" value="{{ old('target_url') }}" class="form-input w-full" placeholder="https://example.com/page-to-optimize">
        </div>

        <div>
            <label class="form-label">Competitor URLs (optional)</label>
            <template x-for="(url, i) in competitorUrls" :key="i">
                <div class="flex gap-2 mb-2">
                    <input type="url" :name="'competitor_urls[' + i + ']'" x-model="competitorUrls[i]" class="form-input flex-1" placeholder="https://competitor.com/similar-page">
                    <button type="button" @click="removeUrl(i)" x-show="competitorUrls.length > 1" class="p-2 text-gray-400 hover:text-red-500">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
            <button type="button" @click="addUrl()" x-show="competitorUrls.length < 5" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">+ Add Competitor</button>
        </div>

        <div class="pt-3 border-t border-gray-100">
            <button type="submit" class="btn btn-primary">Generate Brief</button>
            <span class="text-xs text-gray-400 ml-3">This may take 15-30 seconds</span>
        </div>
    </div>
</form>
@endif
@endsection
