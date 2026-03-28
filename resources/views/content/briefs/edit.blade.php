@extends('layouts.app')

@section('title', 'Edit Brief — ' . $brief->keyword)

@section('content')
<div class="mb-6">
    <a href="{{ route('content.briefs.show', [$project, $brief]) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Brief
    </a>
    <h1 class="page-title mt-3">Edit Brief: {{ $brief->keyword }}</h1>
</div>

<form method="POST" action="{{ route('content.briefs.update', [$project, $brief]) }}">
    @csrf
    @method('PUT')

    <div class="card p-6 mb-6">
        <label class="form-label">Status</label>
        <select name="status" class="form-select w-48">
            @foreach(['draft', 'in_progress', 'published', 'optimized'] as $status)
            <option value="{{ $status }}" {{ $brief->status === $status ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
            @endforeach
        </select>
    </div>

    @if($brief->sections->isNotEmpty())
    <div class="space-y-4">
        @foreach($brief->sections as $i => $section)
        <div class="card p-5">
            <input type="hidden" name="sections[{{ $i }}][id]" value="{{ $section->id }}">
            <div class="flex items-center gap-3 mb-3">
                <span class="badge bg-indigo-100 text-indigo-700">{{ $section->getSectionLabel() }}</span>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="form-label">Heading</label>
                    <input type="text" name="sections[{{ $i }}][heading]" value="{{ $section->heading }}" class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Word Count Target</label>
                    <input type="number" name="sections[{{ $i }}][word_count_target]" value="{{ $section->word_count_target }}" class="form-input w-32" min="0">
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    <div class="mt-6">
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </div>
</form>
@endsection
