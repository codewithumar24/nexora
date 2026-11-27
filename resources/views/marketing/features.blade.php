@extends('layouts.marketing')
@section('title', __('features.title') . ' — ' . config('nexora.brand.name'))
@section('description', __('features.description'))

@section('content')
<x-marketing.page-header :eyebrow="__('features.eyebrow')" :title="__('features.headline')" :body="__('features.subheadline')">
    <x-slot:actions>
        <a href="{{ route('register') }}" class="btn btn-primary">{{ __('marketing.hero_cta_primary') }}</a>
    </x-slot:actions>
</x-marketing.page-header>

@php
    $capabilities = [
        ['id' => 'connect',   'title' => __('features.f1_title'), 'body' => __('features.f1_body'), 'points' => [__('features.f1_p1'), __('features.f1_p2'), __('features.f1_p3')]],
        ['id' => 'model',     'title' => __('features.f2_title'), 'body' => __('features.f2_body'), 'points' => [__('features.f2_p1'), __('features.f2_p2'), __('features.f2_p3')]],
        ['id' => 'forecasting','title'=> __('features.f3_title'), 'body' => __('features.f3_body'), 'points' => [__('features.f3_p1'), __('features.f3_p2'), __('features.f3_p3')]],
        ['id' => 'alerts',    'title' => __('features.f4_title'), 'body' => __('features.f4_body'), 'points' => [__('features.f4_p1'), __('features.f4_p2'), __('features.f4_p3')]],
        ['id' => 'reports',   'title' => __('features.f5_title'), 'body' => __('features.f5_body'), 'points' => [__('features.f5_p1'), __('features.f5_p2'), __('features.f5_p3')]],
        ['id' => 'governance','title' => __('features.f6_title'), 'body' => __('features.f6_body'), 'points' => [__('features.f6_p1'), __('features.f6_p2'), __('features.f6_p3')]],
    ];
    $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->translatedFormat('M'))->all();
@endphp

@foreach ($capabilities as $index => $capability)
<section class="section {{ $index % 2 ? 'section--paper' : '' }}" id="{{ $capability['id'] }}">
    <div class="shell grid grid-2" style="gap:56px;align-items:center">
        <div class="stack {{ $index % 2 ? 'order-2' : '' }}" style="{{ $index % 2 ? 'order:2' : '' }}">
            <h2 class="t-2">{{ $capability['title'] }}</h2>
            <p class="lede">{{ $capability['body'] }}</p>
            <ul class="stack-s" style="list-style:none;padding:0;margin:6px 0 0">
                @foreach ($capability['points'] as $point)
                    <li class="row-tight" style="align-items:flex-start">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--positive)" stroke-width="2.5" stroke-linecap="round" style="margin-top:4px;flex:none" aria-hidden="true"><path d="M4 12.5l5 5L20 6.5"/></svg>
                        <span class="t-small">{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div style="{{ $index % 2 ? 'order:1' : '' }}">
            @switch($capability['id'])
                @case('forecasting')
                    <x-chart id="f-{{ $capability['id'] }}" type="line" height="md" prefix="$" suffix="K"
                        :labels="$months"
                        :datasets="[
                            ['label' => __('marketing.series_actual'), 'data' => [186, 203, 219, 214, 232, 241], 'fill' => true],
                            ['label' => __('marketing.series_forecast'), 'data' => [null, null, null, null, 232, 258], 'dashed' => true, 'color' => '#FF8A3D'],
                        ]" />
                    @break
                @case('model')
                    <x-chart id="f-{{ $capability['id'] }}" type="bar" height="md"
                        :labels="[__('features.seg_direct'), __('features.seg_search'), __('features.seg_partner'), __('features.seg_social'), __('features.seg_email')]"
                        :datasets="[['label' => __('marketing.metric_revenue'), 'data' => [92, 74, 51, 38, 26]]]" />
                    @break
                @case('alerts')
                    <div class="panel">
                        <div class="panel-head"><span class="t-4">{{ __('features.alert_panel') }}</span></div>
                        <div class="timeline panel-body">
                            @foreach ([
                                ['signal', __('features.alert_1_title'), __('features.alert_1_body')],
                                ['positive', __('features.alert_2_title'), __('features.alert_2_body')],
                                ['', __('features.alert_3_title'), __('features.alert_3_body')],
                            ] as [$tone, $alertTitle, $alertBody])
                                <div class="timeline-item {{ $tone ? 'is-'.$tone : '' }}">
                                    <span class="timeline-pip"></span>
                                    <div><div class="t-small" style="font-weight:600">{{ $alertTitle }}</div><div class="t-micro muted">{{ $alertBody }}</div></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @break
                @default
                    <x-chart id="f-{{ $capability['id'] }}" type="line" height="md"
                        :labels="$months"
                        :datasets="[['label' => __('features.chart_generic'), 'data' => [1240, 1390, 1310, 1580, 1720, 1890], 'fill' => true]]" />
            @endswitch
        </div>
    </div>
</section>
@endforeach

@endsection
