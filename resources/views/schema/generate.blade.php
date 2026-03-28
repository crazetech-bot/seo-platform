@extends('layouts.app')
@section('content')
<div>
    <div class="mb-6">
        <a href="{{ route('schema.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->name }}</a>
        <h1 class="page-title mt-1">Generate Schema</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" x-data="{ selectedType: '', submitting: false }">
        {{-- Left column: Input Form --}}
        <div class="card p-6">
            <form method="POST" action="{{ route('schema.generate', $project) }}" @submit="submitting = true">
                @csrf

                {{-- Step 1: Page URL --}}
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold mr-1">1</span>
                        Page URL
                    </label>
                    <input type="url" name="page_url" required placeholder="https://example.com/page"
                           value="{{ old('page_url') }}"
                           class="form-input">
                    @error('page_url')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Step 2: Schema Type Selector --}}
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold mr-1">2</span>
                        Select Schema Type
                    </label>
                    <input type="hidden" name="schema_type" :value="selectedType">

                    @php
                        $schemaOptions = [
                            ['name' => 'Article', 'desc' => 'Blog posts & news articles'],
                            ['name' => 'FAQPage', 'desc' => 'Frequently asked questions'],
                            ['name' => 'Product', 'desc' => 'Product listings & details'],
                            ['name' => 'LocalBusiness', 'desc' => 'Local business information'],
                            ['name' => 'BreadcrumbList', 'desc' => 'Navigation breadcrumbs'],
                            ['name' => 'HowTo', 'desc' => 'Step-by-step instructions'],
                            ['name' => 'Event', 'desc' => 'Events & happenings'],
                            ['name' => 'VideoObject', 'desc' => 'Video content metadata'],
                            ['name' => 'Organization', 'desc' => 'Company or org details'],
                            ['name' => 'Recipe', 'desc' => 'Cooking recipes'],
                            ['name' => 'JobPosting', 'desc' => 'Job listings'],
                            ['name' => 'Course', 'desc' => 'Educational courses'],
                        ];
                    @endphp

                    <div class="grid grid-cols-3 gap-2">
                        @foreach($schemaOptions as $option)
                            <button type="button"
                                    @click="selectedType = '{{ $option['name'] }}'"
                                    :class="selectedType === '{{ $option['name'] }}' ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-200' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50'"
                                    class="p-3 border rounded-lg text-left transition-all">
                                <p class="text-sm font-medium text-gray-900">{{ $option['name'] }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $option['desc'] }}</p>
                            </button>
                        @endforeach
                    </div>
                    @error('schema_type')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Step 3: Generate --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold mr-1">3</span>
                        Generate
                    </label>
                    <button type="submit"
                            :disabled="!selectedType || submitting"
                            :class="!selectedType || submitting ? 'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700'"
                            class="btn btn-primary w-full justify-center">
                        <template x-if="!submitting">
                            <span class="flex items-center gap-2">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Generate with AI
                            </span>
                        </template>
                        <template x-if="submitting">
                            <span class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                Generating...
                            </span>
                        </template>
                    </button>
                </div>
            </form>
        </div>

        {{-- Right column: Info --}}
        <div class="space-y-6">
            <div class="card p-6">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">How it works</h3>
                <ol class="space-y-3">
                    <li class="flex items-start gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold flex-shrink-0">1</span>
                        <p class="text-sm text-gray-600">Enter the page URL you want to generate schema markup for.</p>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold flex-shrink-0">2</span>
                        <p class="text-sm text-gray-600">Select the appropriate schema type for your content.</p>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold flex-shrink-0">3</span>
                        <p class="text-sm text-gray-600">AI reads and analyzes the page content automatically.</p>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold flex-shrink-0">4</span>
                        <p class="text-sm text-gray-600">Generates valid JSON-LD structured data for your page.</p>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold flex-shrink-0">5</span>
                        <p class="text-sm text-gray-600">Auto-validates the result against Google's requirements.</p>
                    </li>
                </ol>
            </div>

            <div class="card p-6 text-center">
                <p class="text-sm text-gray-500 mb-3">Prefer to start from a pre-built structure?</p>
                <a href="{{ route('schema.templates', $project) }}" class="btn btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
                    Or use a template
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
