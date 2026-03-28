@extends('layouts.app')

@section('title', 'Fill Template: ' . $template->name . ' — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('schema.templates', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Schema Templates
    </a>
    <h1 class="page-title mt-3">Fill Template: {{ $template->name }}</h1>
    <p class="page-subtitle">Fill in the variables below to generate your schema markup</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Left: Variable Form --}}
    <div class="card p-5">
        <h2 class="text-sm font-semibold text-gray-700 mb-4">Template Variables</h2>
        <form method="POST" action="{{ route('schema.template.fill', [$project, $template]) }}">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Page URL</label>
                    <input type="url" name="page_url" required placeholder="https://{{ $project->domain }}/" value="{{ old('page_url') }}" class="form-input">
                    @error('page_url')
                        <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @foreach($template->variables as $variable)
                    @php
                        $key = $variable['key'] ?? '';
                        $type = $variable['type'] ?? 'text';
                        $label = $variable['label'] ?? ucfirst(str_replace('_', ' ', $key));
                        $prefillKeys = ['site_name', 'logo_url', 'business_name'];
                        $prefillValue = in_array($key, $prefillKeys) && isset($project->$key) ? $project->$key : old("variables.{$key}");
                    @endphp
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1.5">{{ $label }}</label>
                        @if($type === 'textarea')
                            <textarea
                                name="variables[{{ $key }}]"
                                rows="3"
                                class="form-input"
                            >{{ $prefillValue }}</textarea>
                        @else
                            <input
                                type="{{ $type === 'url' ? 'url' : ($type === 'date' ? 'date' : 'text') }}"
                                name="variables[{{ $key }}]"
                                value="{{ $prefillValue }}"
                                class="form-input"
                            >
                        @endif
                        @error("variables.{$key}")
                            <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                <button type="submit" class="btn btn-primary">
                    Generate from Template
                </button>
            </div>
        </form>
    </div>

    {{-- Right: Template Preview --}}
    <div class="card p-5">
        <h2 class="text-sm font-semibold text-gray-700 mb-4">Template Preview</h2>
        <pre class="bg-gray-50 rounded-lg border border-gray-200 p-4 overflow-x-auto text-sm font-mono whitespace-pre-wrap">@php
            $jsonString = json_encode($template->template_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $highlighted = preg_replace('/\{\{(\w+)\}\}/', '<span class="text-indigo-600 font-semibold">{{$1}}</span>', e($jsonString));
        @endphp{!! $highlighted !!}</pre>
    </div>
</div>
@endsection
