@props(['kpi', 'icon' => null, 'tone' => null])

@php
    $glyphs = [
        'revenue'             => '<path d="M12 2v20M17 6H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>',
        'customers'           => '<circle cx="9" cy="8" r="4"/><path d="M2 21c1-4 3.8-6 7-6s6 2 7 6M16 4a4 4 0 010 8M19 15c1.5.8 2.5 2.8 3 6"/>',
        'conversion_rate'     => '<path d="M3 4h18l-7 8v7l-4 2v-9z"/>',
        'average_order_value' => '<path d="M6 7h12l-1 13H7z"/><path d="M9 7V5a3 3 0 016 0v2"/>',
    ];
    $tones = ['revenue' => '', 'customers' => 'is-violet', 'conversion_rate' => 'is-dawn', 'average_order_value' => 'is-positive'];
    $key = $kpi['key'] ?? '';
    $glyph = $glyphs[$icon ?? $key] ?? '<path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/>';
    $toneClass = $tone ?? ($tones[$key] ?? '');
    $state = $kpi['trend'] === 'flat' ? 'flat' : ($kpi['improving'] ? 'up' : 'down');
@endphp

<div class="panel kpi" data-kpi="{{ $key }}">
    <div class="kpi-top">
        <div class="kpi-label">{{ $kpi['label'] }}</div>
        <span class="icon-badge {{ $toneClass }}" style="width:38px;height:38px;border-radius:11px">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $glyph !!}</svg>
        </span>
    </div>

    <div class="kpi-value num">{{ $kpi['formatted'] }}</div>

    <div class="kpi-delta is-{{ $state }}" data-suffix="{{ __('dashboard.vs_previous') }}">
        @if ($kpi['trend'] !== 'flat')
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true">
                <path d="{{ $kpi['trend'] === 'up' ? 'M6 15l6-6 6 6' : 'M6 9l6 6 6-6' }}"/>
            </svg>
        @endif
        {{ $kpi['change'] > 0 ? '+' : '' }}{{ $kpi['change'] }}% {{ __('dashboard.vs_previous') }}
    </div>

    @if (! empty($kpi['sparkline']))
        <div class="kpi-spark">
            <canvas data-spark='@json($kpi['sparkline'])' data-spark-trend="{{ $kpi['improving'] ? 'up' : 'down' }}"></canvas>
        </div>
    @endif
</div>
