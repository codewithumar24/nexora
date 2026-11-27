@props([
    'id',
    'title' => null,
    'subtitle' => null,
    'type' => 'line',
    'labels' => [],
    'datasets' => [],
    'height' => 'md',
    'prefix' => '',
    'suffix' => '',
    'actions' => null,
    'horizontal' => false,
    'centerLabel' => null,
    'live' => false,
])

<section class="panel">
    @if ($title)
        <header class="panel-head">
            <div>
                <h3 class="t-4">{{ $title }}</h3>
                @if ($subtitle)<p class="t-micro muted" style="margin:2px 0 0">{{ $subtitle }}</p>@endif
            </div>
            @if ($actions){{ $actions }}@elseif ($live)<span class="live-pill"><span class="dot dot-live"></span>{{ __('dashboard.live') }}</span>@endif
        </header>
    @endif

    <div class="panel-body">
        <div class="chart chart-{{ $height }}">
            <canvas id="chart-{{ $id }}" data-chart-id="chart-{{ $id }}"
                  data-chart='{!! json_encode([
    "type" => $type,
    "labels" => $labels,
    "datasets" => $datasets,
    "prefix" => $prefix,
    "suffix" => $suffix,
    "horizontal" => $horizontal,
    "centerLabel" => $centerLabel,
], JSON_HEX_APOS | JSON_HEX_TAG) !!}'
                    role="img"
                    aria-label="{{ $title ?? __('dashboard.chart') }}"></canvas>
        </div>
    </div>
</section>
