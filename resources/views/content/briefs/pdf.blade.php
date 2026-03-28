<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Content Brief: {{ $brief->keyword }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; line-height: 1.6; }
        h1 { font-size: 20px; color: #111; margin-bottom: 5px; }
        h2 { font-size: 16px; color: #444; margin-top: 20px; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px; }
        h3 { font-size: 13px; color: #555; }
        .meta { color: #888; font-size: 11px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; }
        .badge-blue { background: #dbeafe; color: #1d4ed8; }
        .badge-gray { background: #f3f4f6; color: #6b7280; }
        .section { margin-bottom: 15px; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; }
        ul { padding-left: 20px; }
        li { margin-bottom: 4px; }
    </style>
</head>
<body>
    @php $data = $brief->brief_data ?? []; @endphp

    <h1>Content Brief: {{ $brief->keyword }}</h1>
    <p class="meta">{{ $project->domain }} · {{ ucfirst(str_replace('_', ' ', $brief->content_type)) }} · {{ number_format($brief->target_word_count ?? 0) }} words · Generated {{ $brief->created_at->format('M d, Y') }}</p>

    @if(!empty($data['title_options']))
    <h2>Title Options</h2>
    @foreach($data['title_options'] as $opt)
    <p><strong>{{ $opt['title'] ?? '' }}</strong><br><small>{{ $opt['why'] ?? '' }}</small></p>
    @endforeach
    @endif

    @if(!empty($data['meta_description']))
    <h2>Meta Description</h2>
    <p>{{ $data['meta_description'] }}</p>
    @endif

    <h2>Content Details</h2>
    <p>Search Intent: <span class="badge badge-blue">{{ $data['search_intent'] ?? '—' }}</span></p>
    <p>Content Angle: {{ $data['content_angle'] ?? '—' }}</p>
    <p>Unique Value Prop: {{ $data['unique_value_proposition'] ?? '—' }}</p>

    <h2>Keywords</h2>
    <p><strong>Primary:</strong> {{ $data['primary_keyword'] ?? $brief->keyword }}</p>
    <p><strong>Secondary:</strong> {{ implode(', ', $data['secondary_keywords'] ?? []) }}</p>
    <p><strong>LSI:</strong> {{ implode(', ', $data['lsi_keywords'] ?? []) }}</p>

    @if($brief->sections->isNotEmpty())
    <h2>Content Outline</h2>
    @foreach($brief->sections as $section)
    <div class="section">
        <h3>{{ $section->heading }} <span class="badge badge-gray">{{ $section->getSectionLabel() }} · {{ $section->word_count_target }} words</span></h3>
        @if(!empty($section->talking_points))
        <ul>
            @foreach($section->talking_points as $point)
            <li>{{ $point }}</li>
            @endforeach
        </ul>
        @endif
    </div>
    @endforeach
    @endif

    @if(!empty($data['faq_section']))
    <h2>FAQ Section</h2>
    @foreach($data['faq_section'] as $faq)
    <p><strong>Q: {{ $faq['question'] ?? '' }}</strong></p>
    <p>{{ $faq['answer_guide'] ?? '' }}</p>
    @endforeach
    @endif
</body>
</html>
