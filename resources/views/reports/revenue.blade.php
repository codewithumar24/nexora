<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ locale_direction() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $report->name }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; color:#0E1621; margin:36px; font-size:13px; line-height:1.55; }
        h1 { font-size:24px; margin:0 0 4px; letter-spacing:-.02em; }
        h2 { font-size:15px; margin:28px 0 10px; }
        .muted { color:#55616F; }
        .kpis { display:flex; gap:14px; margin-top:20px; flex-wrap:wrap; }
        .kpi { border:1px solid #D3DAE2; border-radius:4px; padding:14px 16px; min-width:150px; flex:1; }
        .kpi .label { font-size:11px; color:#55616F; }
        .kpi .value { font-size:22px; font-weight:700; letter-spacing:-.02em; margin-top:3px; }
        .kpi .delta { font-size:11px; margin-top:4px; }
        .up { color:#0F9D74; } .down { color:#E5484D; }
        table { width:100%; border-collapse:collapse; margin-top:12px; }
        th { text-align:left; background:#F3F6F9; padding:8px 10px; font-size:11px; color:#55616F; border-bottom:1px solid #D3DAE2; }
        td { padding:8px 10px; border-bottom:1px solid #D3DAE2; }
        .right { text-align:right; }
        .insight { border-left:3px solid #3346D3; background:#ECEFFE; padding:11px 14px; margin-bottom:10px; border-radius:0 4px 4px 0; }
        footer { margin-top:36px; padding-top:14px; border-top:1px solid #D3DAE2; font-size:11px; color:#8B97A5; }
    </style>
</head>
<body>
    <h1>{{ $report->name }}</h1>
    <p class="muted">
        {{ $organization->name }} — {{ $from->translatedFormat('j M Y') }} to {{ $to->translatedFormat('j M Y') }}
    </p>

    <div class="kpis">
        @foreach ($kpis as $kpi)
            <div class="kpi">
                <div class="label">{{ $kpi['label'] }}</div>
                <div class="value">{{ $kpi['formatted'] }}</div>
                <div class="delta {{ $kpi['improving'] ? 'up' : 'down' }}">
                    {{ $kpi['change'] > 0 ? '+' : '' }}{{ $kpi['change'] }}% {{ __('dashboard.vs_previous') }}
                </div>
            </div>
        @endforeach
    </div>

    @if ($insights->isNotEmpty())
        <h2>{{ __('reports.what_changed') }}</h2>
        @foreach ($insights as $insight)
            <div class="insight">
                <strong>{{ $insight->headline }}</strong><br>
                <span class="muted">{{ $insight->body }}</span>
            </div>
        @endforeach
    @endif

    @if ($breakdown->isNotEmpty())
        <h2>{{ __('reports.breakdown') }}</h2>
        <table>
            <thead><tr><th>{{ __('analytics.segment') }}</th><th class="right">{{ __('common.value') }}</th><th class="right">{{ __('analytics.share') }}</th></tr></thead>
            <tbody>
                @php $breakdownTotal = $breakdown->sum('value') ?: 1; @endphp
                @foreach ($breakdown as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="right">{{ number_format($row['value'], 2) }}</td>
                        <td class="right">{{ round(($row['value'] / $breakdownTotal) * 100, 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>{{ __('reports.daily_detail') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('common.date') }}</th>
                @foreach (array_keys($series) as $seriesKey)
                    <th class="right">{{ __('metrics.'.$seriesKey, [], null) ?: $seriesKey }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @php $firstSeries = reset($series) ?: collect(); @endphp
            @foreach ($firstSeries as $index => $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    @foreach ($series as $rows)
                        <td class="right">{{ number_format($rows[$index]['value'] ?? 0, 2) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <footer>
        {{ __('reports.generated_footer', ['app' => config('nexora.brand.name'), 'when' => $generatedAt->translatedFormat('j M Y, H:i')]) }}
    </footer>
</body>
</html>
