<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $report->title }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #1f2937; background: #fff; font-size: 14px; line-height: 1.6; }
        .container { max-width: 900px; margin: 0 auto; padding: 20px 40px; }

        /* Header */
        .report-header { background: #111827; color: #fff; padding: 40px; margin: -20px -40px 30px; }
        .report-header h1 { font-size: 24px; font-weight: 700; margin-bottom: 6px; }
        .report-header .meta { font-size: 13px; color: #9ca3af; }
        .report-header .description { font-size: 13px; color: #d1d5db; margin-top: 10px; }
        .logo-text { font-size: 11px; text-transform: uppercase; letter-spacing: 2px; color: #818cf8; font-weight: 600; margin-bottom: 16px; }

        /* Sections */
        .section { margin-bottom: 30px; page-break-inside: avoid; }
        .section-header { border-bottom: 2px solid #4f46e5; padding-bottom: 8px; margin-bottom: 16px; }
        .section-header h2 { font-size: 18px; font-weight: 700; color: #1f2937; }
        .section-number { display: inline-block; background: #4f46e5; color: #fff; width: 24px; height: 24px; text-align: center; line-height: 24px; border-radius: 6px; font-size: 12px; font-weight: 700; margin-right: 8px; vertical-align: middle; }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 16px; }
        .stats-grid.cols-3 { grid-template-columns: repeat(3, 1fr); }
        .stats-grid.cols-5 { grid-template-columns: repeat(5, 1fr); }
        .stat-box { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; }
        .stat-box .label { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-box .value { font-size: 18px; font-weight: 700; color: #111827; margin-top: 2px; }
        .stat-box .value.green { color: #059669; }
        .stat-box .value.red { color: #e11d48; }

        /* Tables */
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 12px; }
        thead th { background: #f3f4f6; text-align: left; padding: 8px 10px; font-size: 11px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #e5e7eb; }
        thead th.right { text-align: right; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #f3f4f6; }
        tbody td.right { text-align: right; font-variant-numeric: tabular-nums; }
        tbody tr:hover { background: #fafafa; }

        /* Anchor list */
        .anchor-list { margin-top: 8px; }
        .anchor-item { display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px solid #f3f4f6; font-size: 13px; }
        .anchor-item .text { color: #374151; }
        .anchor-item .count { color: #6b7280; font-variant-numeric: tabular-nums; }

        /* Message */
        .message { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; color: #6b7280; font-size: 13px; }

        /* Footer */
        .report-footer { margin-top: 40px; padding-top: 16px; border-top: 1px solid #e5e7eb; text-align: center; font-size: 11px; color: #9ca3af; }

        /* Page breaks */
        .page-break { page-break-before: always; }

        @media print {
            body { font-size: 12px; }
            .container { padding: 10px 20px; }
            .report-header { margin: -10px -20px 20px; padding: 30px; }
            .section { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="container">
        {{-- Header --}}
        <div class="report-header">
            <div class="logo-text">SEO Platform Report</div>
            <h1>{{ $report->title }}</h1>
            <div class="meta">
                {{ $report->project->name ?? 'Cross-project Report' }} &mdash;
                {{ $report->date_from->format('M d, Y') }} to {{ $report->date_to->format('M d, Y') }}
            </div>
            @if($report->description)
                <div class="description">{{ $report->description }}</div>
            @endif
        </div>

        {{-- Sections --}}
        @foreach($sections as $index => $section)
            @if($index > 0 && $index % 3 === 0)
                <div class="page-break"></div>
            @endif

            <div class="section">
                <div class="section-header">
                    <h2><span class="section-number">{{ $index + 1 }}</span>{{ $section['title'] }}</h2>
                </div>

                @php $data = $section['data']; @endphp

                @if(isset($data['error']))
                    <div class="message">Error: {{ $data['error'] }}</div>
                @elseif(isset($data['message']))
                    <div class="message">{{ $data['message'] }}</div>
                @else
                    @switch($section['type'])
                        @case('overview')
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="label">Project</div>
                                    <div class="value" style="font-size: 14px;">{{ $data['project_name'] ?? '—' }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Keywords</div>
                                    <div class="value">{{ number_format($data['total_keywords'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Backlinks</div>
                                    <div class="value">{{ number_format($data['total_backlinks'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Pages Crawled</div>
                                    <div class="value">{{ number_format($data['latest_crawl_pages'] ?? 0) }}</div>
                                </div>
                            </div>
                            @break

                        @case('keywords')
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="label">Total</div>
                                    <div class="value">{{ number_format($data['total'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Avg Position</div>
                                    <div class="value">{{ $data['avg_position'] ?? '—' }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Total Clicks</div>
                                    <div class="value">{{ number_format($data['total_clicks'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Total Impressions</div>
                                    <div class="value">{{ number_format($data['total_impressions'] ?? 0) }}</div>
                                </div>
                            </div>
                            @if(!empty($data['top_keywords']))
                            <table>
                                <thead>
                                    <tr>
                                        <th>Keyword</th>
                                        <th class="right">Volume</th>
                                        <th class="right">Position</th>
                                        <th class="right">Clicks</th>
                                        <th class="right">Impressions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(array_slice($data['top_keywords'], 0, 20) as $kw)
                                    <tr>
                                        <td>{{ $kw['keyword'] }}</td>
                                        <td class="right">{{ number_format($kw['search_volume'] ?? 0) }}</td>
                                        <td class="right">{{ $kw['position'] ?? '—' }}</td>
                                        <td class="right">{{ number_format($kw['clicks'] ?? 0) }}</td>
                                        <td class="right">{{ number_format($kw['impressions'] ?? 0) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endif
                            @break

                        @case('rankings')
                            @if(!empty($data['distribution']))
                            <div class="stats-grid cols-5">
                                @foreach($data['distribution'] as $label => $count)
                                <div class="stat-box">
                                    <div class="label">{{ ucfirst(str_replace('_', ' ', $label)) }}</div>
                                    <div class="value">{{ number_format($count) }}</div>
                                </div>
                                @endforeach
                            </div>
                            <p style="font-size: 12px; color: #9ca3af;">Total tracked keywords: {{ number_format($data['total_tracked'] ?? 0) }}</p>
                            @endif
                            @break

                        @case('backlinks')
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="label">Total</div>
                                    <div class="value">{{ number_format($data['total'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Active</div>
                                    <div class="value green">{{ number_format($data['active'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Lost</div>
                                    <div class="value red">{{ number_format($data['lost'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Avg DA</div>
                                    <div class="value">{{ $data['avg_da'] ?? '—' }}</div>
                                </div>
                            </div>
                            @if(!empty($data['top_anchors']))
                            <h3 style="font-size: 13px; font-weight: 600; color: #6b7280; margin: 12px 0 8px; text-transform: uppercase; letter-spacing: 0.5px;">Top Anchor Texts</h3>
                            <div class="anchor-list">
                                @foreach($data['top_anchors'] as $anchor => $count)
                                <div class="anchor-item">
                                    <span class="text">{{ $anchor ?: '(empty)' }}</span>
                                    <span class="count">{{ $count }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            @break

                        @case('audit')
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="label">Total Pages</div>
                                    <div class="value">{{ number_format($data['total_pages'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Avg Word Count</div>
                                    <div class="value">{{ number_format($data['avg_word_count'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Missing Titles</div>
                                    <div class="value {{ ($data['missing_titles'] ?? 0) > 0 ? 'red' : 'green' }}">{{ $data['missing_titles'] ?? 0 }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Missing Descriptions</div>
                                    <div class="value {{ ($data['missing_descriptions'] ?? 0) > 0 ? 'red' : 'green' }}">{{ $data['missing_descriptions'] ?? 0 }}</div>
                                </div>
                            </div>
                            @if(!empty($data['status_distribution']))
                            <div class="stats-grid">
                                @foreach($data['status_distribution'] as $code => $count)
                                <div class="stat-box">
                                    <div class="label">{{ $code }}</div>
                                    <div class="value">{{ number_format($count) }}</div>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            <p style="font-size: 12px; color: #9ca3af;">Last crawl: {{ $data['crawl_date'] ?? '—' }}</p>
                            @break

                        @case('speed')
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="label">Avg Performance</div>
                                    <div class="value">{{ $data['avg_performance'] ?? '—' }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Avg LCP</div>
                                    <div class="value">{{ $data['avg_lcp'] ?? '—' }} ms</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Avg CLS</div>
                                    <div class="value">{{ $data['avg_cls'] ?? '—' }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Pages Tested</div>
                                    <div class="value">{{ $data['pages_tested'] ?? 0 }}</div>
                                </div>
                            </div>
                            @if(!empty($data['top_pages']))
                            <table>
                                <thead>
                                    <tr>
                                        <th>URL</th>
                                        <th class="right">Score</th>
                                        <th class="right">LCP</th>
                                        <th class="right">CLS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(array_slice($data['top_pages'], 0, 10) as $page)
                                    <tr>
                                        <td style="max-width: 400px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $page['url'] }}</td>
                                        <td class="right">{{ $page['score'] ?? '—' }}</td>
                                        <td class="right">{{ $page['lcp'] ?? '—' }}</td>
                                        <td class="right">{{ $page['cls'] ?? '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endif
                            @break

                        @case('schema')
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="label">Projects</div>
                                    <div class="value">{{ $data['total_projects'] ?? 0 }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Total Pages</div>
                                    <div class="value">{{ number_format($data['total_pages'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Valid</div>
                                    <div class="value green">{{ number_format($data['valid'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Errors</div>
                                    <div class="value red">{{ number_format($data['errors'] ?? 0) }}</div>
                                </div>
                            </div>
                            @break

                        @case('sitemaps')
                            <div class="stats-grid cols-3">
                                <div class="stat-box">
                                    <div class="label">Projects</div>
                                    <div class="value">{{ $data['total_projects'] ?? 0 }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Avg Health Score</div>
                                    <div class="value">{{ $data['avg_health'] ?? '—' }}%</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Total URLs</div>
                                    <div class="value">{{ number_format($data['total_urls'] ?? 0) }}</div>
                                </div>
                            </div>
                            @break

                        @case('gsc')
                            <div class="stats-grid">
                                <div class="stat-box">
                                    <div class="label">Total Queries</div>
                                    <div class="value">{{ number_format($data['total_queries'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Total Clicks</div>
                                    <div class="value">{{ number_format($data['total_clicks'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Total Impressions</div>
                                    <div class="value">{{ number_format($data['total_impressions'] ?? 0) }}</div>
                                </div>
                                <div class="stat-box">
                                    <div class="label">Avg Position</div>
                                    <div class="value">{{ $data['avg_position'] ?? '—' }}</div>
                                </div>
                            </div>
                            @break

                        @default
                            <div class="message">No data available for this section type.</div>
                    @endswitch
                @endif
            </div>
        @endforeach

        {{-- Footer --}}
        <div class="report-footer">
            Generated on {{ $report->generated_at ? $report->generated_at->format('M d, Y \a\t H:i') : now()->format('M d, Y \a\t H:i') }} &mdash; SEO Platform
        </div>
    </div>
</body>
</html>
