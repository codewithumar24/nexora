@php
    // Sources placed around the hub, as percentages of the stage.
    $nodes = [
        ['name' => 'Stripe',     'mark' => 'S',  'bg' => '#635BFF', 'x' => 16, 'y' => 16],
        ['name' => 'Shopify',    'mark' => 'Sh', 'bg' => '#5E8E3E', 'x' => 84, 'y' => 13],
        ['name' => 'HubSpot',    'mark' => 'H',  'bg' => '#FF7A59', 'x' => 91, 'y' => 55],
        ['name' => 'Google Ads', 'mark' => 'G',  'bg' => '#1A73E8', 'x' => 70, 'y' => 91],
        ['name' => 'PostgreSQL', 'mark' => 'Pg', 'bg' => '#336791', 'x' => 22, 'y' => 88],
        ['name' => 'Salesforce', 'mark' => 'Sf', 'bg' => '#00A1E0', 'x' => 9,  'y' => 52],
    ];
@endphp

<div class="scene-inner">
    <div class="scene-copy">
        <h2>{{ __('auth.scene_headline') }}</h2>
        <p>{{ __('auth.scene_body') }}</p>
    </div>

    <div class="hub">
        <svg class="hub-lines" viewBox="0 0 100 74" preserveAspectRatio="none">
            @foreach ($nodes as $i => $node)
                @php
                    $x = $node['x']; $y = $node['y'] * 0.74;
                    $cx = 50; $cy = 37;
                    $path = "M{$x},{$y} Q" . (($x + $cx) / 2 + ($i % 2 ? 6 : -6)) . "," . (($y + $cy) / 2) . " {$cx},{$cy}";
                @endphp
                <path id="hubPath{{ $i }}" class="hub-line" d="{{ $path }}" vector-effect="non-scaling-stroke"/>
                <circle r="1" class="hub-packet">
                    <animateMotion dur="{{ 2.4 + $i * 0.35 }}s" repeatCount="indefinite" begin="{{ $i * 0.4 }}s">
                        <mpath href="#hubPath{{ $i }}"/>
                    </animateMotion>
                    <animate attributeName="opacity" values="0;1;1;0" dur="{{ 2.4 + $i * 0.35 }}s" repeatCount="indefinite" begin="{{ $i * 0.4 }}s"/>
                </circle>
            @endforeach
        </svg>

        <div class="hub-core">
            <div>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V5l8 9 8-9v14"/></svg>
                <strong>{{ __('auth.scene_core') }}</strong>
            </div>
        </div>

        @foreach ($nodes as $i => $node)
            <div class="hub-node" style="left:{{ $node['x'] }}%;top:{{ $node['y'] }}%;animation-delay:{{ 200 + $i * 120 }}ms, -{{ $i * 1.1 }}s">
                <i style="background:{{ $node['bg'] }}">{{ $node['mark'] }}</i>
                <span>{{ $node['name'] }}<small>● {{ __('auth.scene_synced') }}</small></span>
            </div>
        @endforeach
    </div>

    <div class="scene-brief">
        <div class="spread t-micro" style="margin-bottom:8px">
            <span class="row-tight" style="font-weight:600;color:var(--brand)"><span class="dot dot-live"></span>{{ __('auth.scene_core') }}</span>
            <span class="faint">{{ __('auth.scene_brief_label') }}</span>
        </div>
        <p data-typewriter='@json(__('auth.scene_lines'))'>{{ __('auth.scene_lines')[0] ?? '' }}</p>
    </div>

    <div class="scene-kpis">
        <div><span>{{ __('auth.aside_metric_1') }}</span><strong class="num" data-tick="248420,900,0" data-prefix="$">$248,420</strong></div>
        <div><span>{{ __('auth.aside_metric_2') }}</span><strong class="num" data-tick="18492,14,0">18,492</strong></div>
        <div><span>{{ __('auth.aside_metric_3') }}</span><strong class="num" data-tick="91.6,.15,1" data-suffix="%">91.6%</strong></div>
    </div>

    <p class="t-micro faint" style="margin:0">{{ __('auth.aside_footnote') }}</p>
</div>
