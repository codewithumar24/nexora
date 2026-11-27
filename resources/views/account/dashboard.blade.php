@extends('layouts.app')
@section('title', __('dashboard.title') . ' — ' . config('nexora.brand.name'))

@php
    $symbol = config('nexora.currencies.'.$organization->currency.'.symbol', '$');
    $lead = $insights->first();
@endphp

@section('page_head')
    <div class="stack-s">
        <h1>{{ __('dashboard.greeting', ['name' => auth()->user()->first_name]) }}</h1>
        <p class="muted" style="margin:0">{{ __('dashboard.subtitle', ['workspace' => $organization->name]) }}</p>
    </div>

    <div class="row">
        <span class="live-pill" data-live-pill title="{{ __('dashboard.auto_refresh') }}">
            <span class="dot dot-live"></span>
            <span data-updated-at="{{ now()->getTimestampMs() }}"
                  data-just-now="{{ __('dashboard.updated_just_now') }}"
                  data-mins-ago="{{ __('dashboard.updated_mins_ago') }}">{{ __('dashboard.updated_just_now') }}</span>
        </span>

        <div class="segmented" data-range-group="{{ route('account.data') }}" data-live="60" role="group" aria-label="{{ __('dashboard.date_range') }}">
            @foreach (['7d', '30d', '90d', '1y'] as $option)
                <button type="button" data-range="{{ $option }}" aria-pressed="{{ $range === $option ? 'true' : 'false' }}">
                    {{ __('dashboard.range_'.$option) }}
                </button>
            @endforeach
        </div>
    </div>
@endsection

@section('content')

{{-- Today's brief: the most important insight, written out, at the top --}}
<section class="welcome">
    <div class="spread" style="align-items:flex-start;gap:20px">
        <div class="stack-s" style="max-width:72ch">
            <span class="row-tight t-small" style="font-weight:700;color:var(--brand)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/></svg>
                {{ __('dashboard.brief_title') }} · {{ now()->translatedFormat('l j F') }}
            </span>
            @if ($lead)
                <h2 class="t-3" style="font-size:1.35rem">{{ $lead->headline }}</h2>
                <p class="muted" style="margin:0;font-size:1.0625rem">{{ $lead->body }}</p>
            @else
                <p class="muted" style="margin:0;font-size:1.0625rem">{{ __('dashboard.brief_empty') }}</p>
            @endif
        </div>
        <a href="{{ route('account.analytics') }}" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,.7)">
            {{ __('dashboard.open_analytics') }}
            <svg class="arrow" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>
</section>

<div class="grid grid-4" style="margin-bottom:24px">
    @foreach ($kpis as $kpi)
        <x-kpi :kpi="$kpi" />
    @endforeach
</div>

<div class="grid grid-sidebar" style="margin-bottom:24px">
    <x-chart
        id="revenue"
        :title="__('dashboard.revenue_title')"
        :subtitle="__('dashboard.revenue_subtitle', ['range' => __('dashboard.range_'.$range)])"
        height="lg"
        live
        :prefix="$symbol"
        :labels="$revenue->pluck('label')->all()"
        :datasets="[['label' => __('marketing.metric_revenue'), 'data' => $revenue->pluck('value')->all(), 'fill' => true]]" />

    {{-- The assistant sits beside the chart because that is where the question occurs --}}
    <section class="panel" id="assistant" data-endpoint="{{ route('account.assistant') }}" data-range="{{ $range }}" style="display:flex;flex-direction:column">
        <header class="panel-head">
            <h3 class="t-4 row-tight">
                <span class="icon-badge" style="width:30px;height:30px;border-radius:9px">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/></svg>
                </span>
                {{ __('dashboard.assistant_title') }}
            </h3>
            <span class="badge badge-positive"><span class="dot dot-live"></span>{{ __('dashboard.assistant_live') }}</span>
        </header>

        <div class="panel-body assistant" style="flex:1;align-content:space-between">
            <div class="assistant-thread">
                <div class="bubble bubble-nx">{{ __('dashboard.assistant_opening') }}</div>
            </div>

            <div class="stack-s">
                <div class="assistant-chips">
                    <button class="chip" type="button">{{ __('dashboard.assistant_chip_1') }}</button>
                    <button class="chip" type="button">{{ __('dashboard.assistant_chip_2') }}</button>
                    <button class="chip" type="button">{{ __('dashboard.assistant_chip_3') }}</button>
                </div>

                <form class="row-tight">
                    <label class="visually-hidden" for="assistantInput">{{ __('dashboard.assistant_label') }}</label>
                    <input id="assistantInput" class="input" name="question" autocomplete="off"
                           placeholder="{{ __('dashboard.assistant_placeholder') }}">
                    <button class="btn btn-primary btn-icon" type="submit" aria-label="{{ __('dashboard.ask') }}" style="width:48px;height:48px;flex:none">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </section>
</div>

<div class="grid grid-3" style="margin-bottom:24px">
    <x-chart
        id="customers"
        :title="__('dashboard.customers_title')"
        type="bar"
        height="md"
        live
        :labels="$customers->pluck('label')->all()"
        :datasets="[['label' => __('marketing.metric_customers'), 'data' => $customers->pluck('value')->all(), 'color' => '#8B5CF6']]" />

    <x-chart
        id="channels"
        :title="__('dashboard.channels_title')"
        :subtitle="__('dashboard.channels_subtitle')"
        type="doughnut"
        height="md"
        :prefix="$symbol"
        :center-label="__('marketing.metric_revenue')"
        :labels="$channels->pluck('label')->all()"
        :datasets="[['label' => __('marketing.metric_revenue'), 'data' => $channels->pluck('value')->all()]]" />

    <x-chart
        id="regions"
        :title="__('dashboard.regions_title')"
        :subtitle="__('dashboard.regions_subtitle')"
        type="bar"
        height="md"
        :horizontal="true"
        :labels="$regions->pluck('label')->all()"
        :datasets="[['label' => __('marketing.metric_customers'), 'data' => $regions->pluck('value')->all(), 'color' => '#12A594']]" />
</div>

{{-- Forward view --}}
@if ($forecast->isNotEmpty())
<div style="margin-bottom:24px">
    <x-chart
        id="forecast"
        :title="__('dashboard.forecast_title')"
        :subtitle="__('dashboard.forecast_subtitle')"
        height="md"
        :prefix="$symbol"
        :labels="$forecast->pluck('label')->all()"
        :datasets="[
            ['label' => __('dashboard.forecast_upper'), 'data' => $forecast->pluck('upper')->all(), 'color' => '#B8C2D6', 'dashed' => true, 'fillTo' => '+2'],
            ['label' => __('dashboard.forecast_expected'), 'data' => $forecast->pluck('value')->all(), 'color' => '#FF8A3D'],
            ['label' => __('dashboard.forecast_lower'), 'data' => $forecast->pluck('lower')->all(), 'color' => '#B8C2D6', 'dashed' => true],
        ]" />
</div>
@endif

<div class="grid grid-3">
    {{-- Insights --}}
    <section class="panel">
        <header class="panel-head"><h3 class="t-4">{{ __('dashboard.insights_title') }}</h3></header>
        <div class="panel-body stack-s">
            @forelse ($insights as $insight)
                <article class="callout callout-{{ $insight->impact === 'positive' ? 'positive' : ($insight->impact === 'negative' ? 'signal' : '') }}">
                    <h4 class="t-small" style="font-family:var(--font-body);font-weight:700;margin-bottom:4px">{{ $insight->headline }}</h4>
                    <p class="t-small" style="margin:0">{{ $insight->body }}</p>
                    <div class="meter" style="margin-top:10px;height:5px" title="{{ __('dashboard.confidence', ['value' => $insight->confidence]) }}">
                        <i style="width:{{ (int) $insight->confidence }}%"></i>
                    </div>
                    <p class="t-micro faint" style="margin:6px 0 0">{{ __('dashboard.confidence', ['value' => $insight->confidence]) }}</p>
                </article>
            @empty
                <x-empty :title="__('dashboard.no_insights_title')" :body="__('dashboard.no_insights_body')" />
            @endforelse
        </div>
    </section>

    {{-- Alerts --}}
    <section class="panel">
        <header class="panel-head">
            <h3 class="t-4">{{ __('dashboard.alerts_title') }}</h3>
            <a href="{{ route('account.alerts.index') }}" class="btn btn-quiet btn-sm">{{ __('common.view_all') }}</a>
        </header>
        <div class="panel-body timeline">
            @forelse ($alerts as $alert)
                <div class="timeline-item is-{{ $alert->severity === 'critical' ? 'signal' : ($alert->severity === 'info' ? 'positive' : '') }}">
                    <span class="timeline-pip"></span>
                    <div>
                        <div class="t-small" style="font-weight:600">{{ $alert->title }}</div>
                        <div class="t-small muted">{{ Str::limit($alert->body, 90) }}</div>
                        <div class="t-micro faint">{{ $alert->created_at->diffForHumans() }}</div>
                    </div>
                </div>
            @empty
                <x-empty :title="__('dashboard.no_alerts_title')" :body="__('dashboard.no_alerts_body')" />
            @endforelse
        </div>
    </section>

    {{-- Sources --}}
    <section class="panel">
        <header class="panel-head">
            <h3 class="t-4">{{ __('dashboard.sources_title') }}</h3>
            <a href="{{ route('account.workspace.sources') }}" class="btn btn-quiet btn-sm">{{ __('common.manage') }}</a>
        </header>
        <div class="panel-body">
            @forelse ($sources as $source)
                <div class="list-row">
                    <div class="row-tight" style="gap:12px">
                        <span class="avatar avatar-initials" style="border-radius:10px">{{ initials_of($source->name) }}</span>
                        <div>
                            <div class="t-small" style="font-weight:600">{{ $source->name }}</div>
                            <div class="t-micro faint">
                                {{ $source->last_synced_at ? __('dashboard.synced', ['when' => $source->last_synced_at->diffForHumans()]) : __('dashboard.never_synced') }}
                            </div>
                        </div>
                    </div>
                    <x-status :status="$source->status" />
                </div>
            @empty
                <x-empty :title="__('dashboard.no_sources_title')" :body="__('dashboard.no_sources_body')">
                    <x-slot:action>
                        <a href="{{ route('account.workspace.sources') }}" class="btn btn-primary btn-sm">{{ __('dashboard.connect_source') }}</a>
                    </x-slot:action>
                </x-empty>
            @endforelse
        </div>
    </section>
</div>
@endsection
