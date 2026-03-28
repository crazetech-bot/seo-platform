@extends('layouts.app')
@section('content')
<div class="max-w-2xl mx-auto">
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.keywords', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Keywords</a>
            <h1 class="page-title">Add Local Keywords</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('local-seo.keywords.store', $project) }}" class="card p-6 space-y-5">
        @csrf

        <div>
            <label class="form-label">Keywords (one per line)</label>
            <textarea name="keywords" rows="8" required
                      class="form-input font-mono"
                      placeholder="plumber&#10;emergency plumber&#10;water heater repair&#10;drain cleaning">{{ old('keywords') }}</textarea>
            @error('keywords') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Location Modifier</label>
            <input type="text" name="location_modifier" value="{{ old('location_modifier', $project->primary_city ? 'in ' . $project->primary_city : '') }}"
                   class="form-input"
                   placeholder="near me, in London, Manchester...">
            <p class="text-xs text-gray-400 mt-1">Added to each keyword for local ranking checks</p>
        </div>

        @if(!empty($suggestions))
            <div>
                <h3 class="text-sm font-semibold text-gray-900 mb-2">AI Suggestions</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($suggestions as $s)
                        <button type="button"
                                onclick="document.querySelector('textarea[name=keywords]').value += '\n' + '{{ $s['keyword'] ?? '' }}'"
                                class="badge bg-indigo-100 text-indigo-700 cursor-pointer hover:bg-indigo-200">
                            + {{ $s['keyword'] ?? 'Unknown' }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('local-seo.keywords', $project) }}" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-primary">Add Keywords</button>
        </div>
    </form>
</div>
@endsection