@extends('layouts.app')

@section('title', $generated->schema_type . ' Schema — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('schema.generated', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Generated Schemas
    </a>
    <div class="flex items-center justify-between mt-3">
        <div>
            <h1 class="page-title">{{ $generated->schema_type }}</h1>
            <p class="page-subtitle">{{ $generated->page_url }}</p>
        </div>
        <div class="flex items-center gap-3">
            @php
                $statusColor = match($generated->status) {
                    'draft' => 'bg-gray-100 text-gray-600',
                    'ready' => 'bg-blue-100 text-blue-700',
                    'deployed' => 'bg-emerald-100 text-emerald-700',
                    'archived' => 'bg-gray-100 text-gray-600',
                    default => 'bg-gray-100 text-gray-600',
                };
            @endphp
            <span class="badge {{ $statusColor }}">{{ ucfirst($generated->status) }}</span>
        </div>
    </div>
</div>

{{-- Action Buttons --}}
<div class="flex items-center gap-2 mb-6" x-data>
    <button
        @click="navigator.clipboard.writeText(JSON.stringify({{ Js::from($generated->generated_json) }}, null, 2)); $el.textContent = 'Copied!'; setTimeout(() => $el.textContent = 'Copy Snippet', 2000)"
        class="btn btn-secondary"
    >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        Copy Snippet
    </button>
    <form method="POST" action="{{ route('schema.generated.deploy', [$project, $generated]) }}">
        @csrf
        <button type="submit" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
            Deploy
        </button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Left: JSON Editor --}}
    <div class="card p-5">
        <h2 class="text-sm font-semibold text-gray-700 mb-4">JSON Editor</h2>
        <form method="POST" action="{{ route('schema.generated.update', [$project, $generated]) }}">
            @csrf
            @method('PUT')
            <div class="mb-4">
                <textarea
                    name="generated_json"
                    class="w-full font-mono text-sm bg-gray-900 text-green-400 rounded-lg border border-gray-700 px-4 py-3 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                    style="min-height: 400px;"
                    spellcheck="false"
                >{{ json_encode($generated->generated_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                @error('generated_json')
                    <p class="text-sm text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-4">
                <label class="block text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Status</label>
                <select name="status" class="form-select">
                    <option value="draft" {{ $generated->status === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="ready" {{ $generated->status === 'ready' ? 'selected' : '' }}>Ready</option>
                    <option value="deployed" {{ $generated->status === 'deployed' ? 'selected' : '' }}>Deployed</option>
                    <option value="archived" {{ $generated->status === 'archived' ? 'selected' : '' }}>Archived</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                Save Changes
            </button>
        </form>
    </div>

    {{-- Right: Implementation --}}
    <div class="card p-5" x-data>
        <h2 class="text-sm font-semibold text-gray-700 mb-4">Implementation</h2>
        <p class="text-sm text-gray-500 mb-3">Add this to your page:</p>

        @if(session('snippet'))
            <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200">
                <p class="text-sm font-medium text-emerald-700">{{ session('snippet') }}</p>
            </div>
        @endif

        <div class="relative">
            <pre class="bg-gray-50 rounded-lg border border-gray-200 p-4 overflow-x-auto text-sm"><code>&lt;script type="application/ld+json"&gt;
{{ json_encode($generated->generated_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}
&lt;/script&gt;</code></pre>
            <button
                @click="
                    const snippet = `<script type=&quot;application/ld+json&quot;>\n{{ str_replace(['\\', '`', '$'], ['\\\\', '\`', '\$'], json_encode($generated->generated_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) }}\n</` + `script>`;
                    navigator.clipboard.writeText(snippet);
                    $el.textContent = 'Copied!';
                    setTimeout(() => $el.textContent = 'Copy to Clipboard', 2000);
                "
                class="btn btn-secondary btn-xs absolute top-2 right-2"
            >
                Copy to Clipboard
            </button>
        </div>
    </div>
</div>
@endsection
