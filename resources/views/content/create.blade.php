@extends('layouts.app')

@section('title', 'New Content Project')

@section('content')
<div class="mb-6">
    <a href="{{ route('content.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Projects
    </a>
    <h1 class="page-title mt-3">New Content Project</h1>
    <p class="page-subtitle">Set up a project to analyze and optimize your content</p>
</div>

<form method="POST" action="{{ route('content.store') }}" x-data="{
    brandVoice: 'professional',
    seedUrls: [''],
    addUrl() { if (this.seedUrls.length < 20) this.seedUrls.push(''); },
    removeUrl(i) { this.seedUrls.splice(i, 1); }
}">
    @csrf

    <div class="card p-6 space-y-5">
        <div>
            <label class="form-label">Project Name</label>
            <input type="text" name="name" value="{{ old('name') }}" required class="form-input w-full" placeholder="e.g., Blog Content Optimization">
            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Domain</label>
            <input type="text" name="domain" value="{{ old('domain') }}" required class="form-input w-full" placeholder="e.g., example.com">
            @error('domain') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Target Audience</label>
            <textarea name="target_audience" rows="2" class="form-input w-full" placeholder="Describe your target audience (e.g., small business owners looking to improve their online presence)">{{ old('target_audience') }}</textarea>
        </div>

        <div>
            <label class="form-label">Brand Voice</label>
            <input type="hidden" name="brand_voice" :value="brandVoice">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                @foreach(['professional', 'casual', 'technical', 'friendly'] as $voice)
                <button type="button"
                    @click="brandVoice = '{{ $voice }}'"
                    :class="brandVoice === '{{ $voice }}' ? 'ring-2 ring-indigo-500 bg-indigo-50 border-indigo-300' : 'border-gray-200 hover:border-gray-300'"
                    class="p-3 rounded-lg border text-center transition-all">
                    <p class="text-sm font-medium text-gray-900">{{ ucfirst($voice) }}</p>
                    <p class="text-[11px] text-gray-500 mt-0.5">
                        @if($voice === 'professional') Formal, authoritative @endif
                        @if($voice === 'casual') Relaxed, conversational @endif
                        @if($voice === 'technical') Precise, data-driven @endif
                        @if($voice === 'friendly') Warm, approachable @endif
                    </p>
                </button>
                @endforeach
            </div>
        </div>

        <div>
            <label class="form-label">Seed URLs to Analyze</label>
            <p class="text-xs text-gray-500 mb-2">Add URLs to crawl and analyze immediately (optional)</p>
            <template x-for="(url, i) in seedUrls" :key="i">
                <div class="flex gap-2 mb-2">
                    <input type="url" :name="'seed_urls[' + i + ']'" x-model="seedUrls[i]" class="form-input flex-1" placeholder="https://example.com/page">
                    <button type="button" @click="removeUrl(i)" x-show="seedUrls.length > 1" class="p-2 text-gray-400 hover:text-red-500">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
            <button type="button" @click="addUrl()" x-show="seedUrls.length < 20" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">+ Add URL</button>
        </div>

        <div class="pt-3 border-t border-gray-100">
            <button type="submit" class="btn btn-primary">Create Project</button>
        </div>
    </div>
</form>
@endsection
