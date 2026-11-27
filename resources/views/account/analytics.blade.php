@extends('layouts.app')
@section('title', __('nav.analytics') . ' — ' . config('nexora.brand.name'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('analytics.headline') }}</h1>
        <p class="muted t-small">{{ __('analytics.subheadline') }}</p>
    </div>

    <div class="row-tight">
        <div class="segmented" data-range-group="{{ route('account.data') }}" role="group" aria-label="{{ __('dashboard.date_range') }}">
            @foreach (['7d', '30d', '90d', '1y'] as $option)
                <a href="{{ route('account.analytics', ['tab' => $tab, 'range' => $option]) }}"
                   class="btn btn-sm {{ $range === $option ? 'btn-primary' : 'btn-quiet' }}">{{ __('dashboard.range_'.$option) }}</a>
            @endforeach
        </div>
        <a href="{{ route('account.reports.index') }}" class="btn btn-outline btn-sm">{{ __('analytics.export') }}</a>
    </div>
@endsection

@section('content')

<nav class="tabs" style="margin-bottom:24px" aria-label="{{ __('analytics.sections') }}">
    @foreach ($tabs as $tabKey)
        <a href="{{ route('account.analytics', ['tab' => $tabKey, 'range' => $range]) }}"
           class="tab" aria-selected="{{ $tab === $tabKey ? 'true' : 'false' }}">{{ __('analytics.tab_'.$tabKey) }}</a>
    @endforeach
</nav>

<div class="grid grid-4" style="margin-bottom:24px">
    @foreach ($kpis as $kpi)
        <x-kpi :kpi="$kpi" />
    @endforeach
</div>

<div class="grid grid-2" style="margin-bottom:24px">
    @foreach (array_slice($series, 0, 2, true) as $key => $rows)
        <x-chart
            :id="$key"
            :title="__('metrics.'.$key)"
            height="md"
            :labels="$rows->pluck('label')->all()"
            :datasets="[['label' => __('metrics.'.$key), 'data' => $rows->pluck('value')->all(), 'fill' => true]]" />
    @endforeach
</div>

<div class="grid grid-2">
    @if ($breakdown->isNotEmpty())
        <x-chart
            id="breakdown"
            :title="__('analytics.breakdown_title')"
            :subtitle="__('analytics.breakdown_subtitle')"
            type="bar"
            height="md"
            :labels="$breakdown->pluck('label')->all()"
            :datasets="[['label' => __('analytics.share'), 'data' => $breakdown->pluck('value')->all()]]" />
    @endif

    @if ($forecast->isNotEmpty())
        <x-chart
            id="tab-forecast"
            :title="__('dashboard.forecast_title')"
            :subtitle="__('dashboard.forecast_subtitle')"
            height="md"
            :labels="$forecast->pluck('label')->all()"
            :datasets="[['label' => __('dashboard.forecast_expected'), 'data' => $forecast->pluck('value')->all(), 'fill' => true, 'dashed' => true, 'color' => '#FF8A3D']]" />
    @endif
</div>
@endsection
