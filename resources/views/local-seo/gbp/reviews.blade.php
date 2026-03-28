@extends('layouts.app')
@section('content')
<div>
    <div class="page-header">
        <div>
            <a href="{{ route('local-seo.show', $project) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $project->business_name }}</a>
            <h1 class="page-title">Review Management</h1>
        </div>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="stat-card text-center">
            <div class="flex items-center justify-center gap-1">
                <span class="text-2xl font-bold text-amber-500">{{ $metrics['avg_rating'] }}</span>
                <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
            </div>
            <p class="text-xs text-gray-500 mt-1">Avg Rating ({{ $metrics['total'] }} reviews)</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $metrics['response_rate'] >= 80 ? 'text-emerald-600' : 'text-amber-600' }}">{{ $metrics['response_rate'] }}%</p>
            <p class="text-xs text-gray-500 mt-1">Response Rate</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $metrics['unanswered'] > 0 ? 'text-red-600' : 'text-gray-400' }}">{{ $metrics['unanswered'] }}</p>
            <p class="text-xs text-gray-500 mt-1">Unanswered (48h+)</p>
        </div>
        <div class="stat-card text-center">
            <div class="flex items-center justify-center gap-2">
                <canvas id="sentimentChart" width="60" height="60"></canvas>
            </div>
            <p class="text-xs text-gray-500 mt-1">Sentiment</p>
        </div>
    </div>

    {{-- Rating Distribution --}}
    <div class="card p-5 mb-6">
        <h3 class="text-sm font-semibold text-gray-900 mb-3">Rating Distribution</h3>
        <div style="height: 120px;"><canvas id="ratingChart"></canvas></div>
    </div>

    {{-- Filter --}}
    <div class="card p-3 mb-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="rating" class="form-select">
                <option value="">All Ratings</option>
                @for($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" {{ request('rating') == $i ? 'selected' : '' }}>{{ $i }} Star</option>
                @endfor
            </select>
            <select name="sentiment" class="form-select">
                <option value="">All Sentiment</option>
                <option value="positive" {{ request('sentiment') === 'positive' ? 'selected' : '' }}>Positive</option>
                <option value="neutral" {{ request('sentiment') === 'neutral' ? 'selected' : '' }}>Neutral</option>
                <option value="negative" {{ request('sentiment') === 'negative' ? 'selected' : '' }}>Negative</option>
            </select>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="new" {{ request('status') === 'new' ? 'selected' : '' }}>New</option>
                <option value="replied" {{ request('status') === 'replied' ? 'selected' : '' }}>Replied</option>
                <option value="flagged" {{ request('status') === 'flagged' ? 'selected' : '' }}>Flagged</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    {{-- Reviews --}}
    <div class="space-y-3">
        @forelse($reviews as $review)
            <div class="card p-5" x-data="{ showReply: false, replyText: '', generating: false }">
                <div class="flex items-start justify-between mb-2">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center">
                            <span class="text-sm font-bold text-indigo-600">{{ strtoupper(substr($review->reviewer_name, 0, 1)) }}</span>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $review->reviewer_name }}</p>
                            <div class="flex gap-0.5 mt-0.5">
                                @for($i = 1; $i <= 5; $i++)
                                    <svg class="w-3.5 h-3.5 {{ $i <= $review->rating ? 'text-amber-400' : 'text-gray-200' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @endfor
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($review->sentiment)
                            @php $sentColors = ['positive' => 'badge-success', 'neutral' => 'badge-neutral', 'negative' => 'badge-danger']; @endphp
                            <span class="badge {{ $sentColors[$review->sentiment] ?? 'badge-neutral' }}">{{ ucfirst($review->sentiment) }}</span>
                        @endif
                        <span class="text-xs text-gray-400">{{ $review->review_date?->diffForHumans() }}</span>
                    </div>
                </div>

                @if($review->comment)
                    <p class="text-sm text-gray-700 mb-2">{{ $review->comment }}</p>
                @endif

                @if($review->keywords && count($review->keywords) > 0)
                    <div class="flex flex-wrap gap-1 mb-2">
                        @foreach($review->keywords as $kw)
                            <span class="badge badge-neutral">{{ $kw }}</span>
                        @endforeach
                    </div>
                @endif

                @if($review->owner_reply)
                    <div class="ml-8 mt-3 p-3 bg-gray-50 rounded-lg border-l-3 border-indigo-300">
                        <p class="text-xs font-semibold text-gray-500 mb-1">Your Reply</p>
                        <p class="text-sm text-gray-700">{{ $review->owner_reply }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ $review->reply_date?->diffForHumans() }}</p>
                    </div>
                @else
                    <div class="mt-3">
                        <button @click="showReply = !showReply" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">Reply to review</button>

                        <div x-show="showReply" x-transition class="mt-2">
                            <button @click="generating = true; fetch('{{ route('local-seo.gbp.generateReply', [$project, $review]) }}').then(r => r.json()).then(d => { replyText = d.reply || ''; generating = false; })"
                                    :disabled="generating"
                                    class="text-xs text-purple-600 hover:text-purple-800 mb-2 inline-flex items-center gap-1">
                                <template x-if="generating"><span class="animate-spin">&#9696;</span></template>
                                Generate AI Reply
                            </button>
                            <form method="POST" action="{{ route('local-seo.gbp.reply', [$project, $review]) }}">
                                @csrf
                                <textarea name="reply_text" x-model="replyText" rows="3"
                                          class="form-input"
                                          placeholder="Write your reply..."></textarea>
                                <button type="submit" class="btn btn-primary mt-2">Post Reply</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="card p-8 text-center text-gray-400">No reviews found.</div>
        @endforelse
    </div>

    @if($reviews instanceof \Illuminate\Pagination\LengthAwarePaginator && $reviews->hasPages())
        <div class="mt-4">{{ $reviews->withQueryString()->links() }}</div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const metrics = @json($metrics);

    new Chart(document.getElementById('sentimentChart'), {
        type: 'doughnut',
        data: {
            datasets: [{ data: [metrics.sentiment.positive, metrics.sentiment.neutral, metrics.sentiment.negative], backgroundColor: ['#059669', '#9ca3af', '#dc2626'], borderWidth: 0 }]
        },
        options: { responsive: false, plugins: { legend: { display: false }, tooltip: { enabled: false } }, cutout: '60%' }
    });

    const dist = metrics.distribution;
    new Chart(document.getElementById('ratingChart'), {
        type: 'bar',
        data: {
            labels: ['5 Star', '4 Star', '3 Star', '2 Star', '1 Star'],
            datasets: [{ data: [dist[5], dist[4], dist[3], dist[2], dist[1]], backgroundColor: ['#059669', '#34d399', '#fbbf24', '#f97316', '#dc2626'] }]
        },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { display: false }, y: { grid: { display: false } } } }
    });
});
</script>
@endpush
@endsection