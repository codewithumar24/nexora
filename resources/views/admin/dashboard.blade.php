@extends('layouts.app')
@section('title', __('nav.admin_console'))

@php
    $ico = fn (string $d) => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
@endphp

@section('page_head')
    <div class="stack-s">
        <h1>{{ __('admin.dashboard_headline') }}</h1>
        <p class="muted" style="margin:0">{{ __('admin.dashboard_subheadline', ['date' => now()->translatedFormat('l j F, H:i')]) }}</p>
    </div>

    <div class="segmented" role="group" aria-label="{{ __('dashboard.date_range') }}">
        @foreach (['7d', '30d', '90d'] as $option)
            <a href="{{ route('admin.dashboard', ['range' => $option]) }}" class="{{ $range === $option ? 'is-current' : '' }}"
               @if ($range === $option) aria-current="true" @endif>{{ __('dashboard.range_'.$option) }}</a>
        @endforeach
    </div>
@endsection

@section('content')

{{-- Headline numbers --}}
<div class="grid grid-4" style="margin-bottom:24px">
    @foreach ([
        ['label' => __('admin.kpi_mrr'), 'value' => currency_format($mrr), 'sub' => __('admin.kpi_mrr_sub'), 'tone' => '', 'icon' => '<path d="M12 2v20M17 6H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>'],
        ['label' => __('admin.kpi_users'), 'value' => number_format($totalUsers), 'sub' => __('admin.kpi_users_sub', ['count' => number_format($newUsers)]), 'tone' => 'is-violet', 'icon' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c1-4 3.8-6 7-6s6 2 7 6M16 4a4 4 0 010 8M19 15c1.5.8 2.5 2.8 3 6"/>'],
        ['label' => __('admin.kpi_active'), 'value' => number_format($activeUsers), 'sub' => __('admin.kpi_active_sub'), 'tone' => 'is-positive', 'icon' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>'],
        ['label' => __('admin.kpi_collected'), 'value' => currency_format($revenueToDate), 'sub' => __('admin.kpi_collected_sub'), 'tone' => 'is-dawn', 'icon' => '<rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h4"/>'],
    ] as $tile)
        <div class="panel kpi">
            <div class="kpi-top">
                <div class="kpi-label">{{ $tile['label'] }}</div>
                <span class="icon-badge {{ $tile['tone'] }}" style="width:38px;height:38px;border-radius:11px">{!! $ico($tile['icon']) !!}</span>
            </div>
            <div class="kpi-value num">{{ $tile['value'] }}</div>
            <div class="t-micro faint" style="margin-top:8px">{{ $tile['sub'] }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-sidebar" style="margin-bottom:24px">
    <x-chart
        id="admin-signups"
        :title="__('admin.chart_signups')"
        :subtitle="__('admin.signups_subtitle')"
        height="md"
        live
        :labels="collect($signupSeries)->pluck('label')->all()"
        :datasets="[['label' => __('admin.new_accounts'), 'data' => collect($signupSeries)->pluck('value')->all(), 'fill' => true]]" />

    {{-- Things that need a person --}}
    <section class="panel">
        <header class="panel-head">
            <div>
                <h2 class="t-4">{{ __('admin.attention_title') }}</h2>
                <p class="t-micro muted" style="margin:2px 0 0">{{ __('admin.attention_subtitle') }}</p>
            </div>
        </header>
        <div class="panel-body">
            @foreach ([
                ['label' => __('admin.attention_trials'), 'value' => $trials, 'route' => route('admin.billing.subscriptions', ['status' => 'trialing']), 'tone' => '', 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
                ['label' => __('admin.attention_overdue'), 'value' => $overdue, 'route' => route('admin.billing.invoices', ['overdue' => 1]), 'tone' => 'is-signal', 'icon' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M12 8v4M12 15v.5"/>'],
                ['label' => __('admin.attention_messages'), 'value' => $unreadMessages, 'route' => route('admin.support.messages', ['status' => 'new']), 'tone' => 'is-dawn', 'icon' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7l8 6 8-6"/>'],
                ['label' => __('admin.attention_tickets'), 'value' => $openTickets, 'route' => route('admin.support.tickets'), 'tone' => 'is-violet', 'icon' => '<path d="M3 9V6a1 1 0 011-1h16a1 1 0 011 1v3a3 3 0 000 6v3a1 1 0 01-1 1H4a1 1 0 01-1-1v-3a3 3 0 000-6z"/>'],
                ['label' => __('admin.attention_failed_logins'), 'value' => $failedLogins, 'route' => route('admin.system.security'), 'tone' => 'is-signal', 'icon' => '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 118 0v3"/>'],
            ] as $item)
                <a href="{{ $item['route'] }}" class="list-row">
                    <span class="row-tight" style="gap:12px">
                        <span class="icon-badge {{ $item['tone'] }}" style="width:36px;height:36px;border-radius:10px">{!! $ico($item['icon']) !!}</span>
                        <span class="t-small" style="font-weight:500">{{ $item['label'] }}</span>
                    </span>
                    <span class="display num" style="font-size:1.25rem;{{ $item['value'] > 0 && $item['tone'] === 'is-signal' ? 'color:var(--signal)' : '' }}"
                          data-count-to="{{ (int) $item['value'] }}">{{ number_format($item['value']) }}</span>
                </a>
            @endforeach
        </div>
    </section>
</div>

<div class="grid grid-2" style="margin-bottom:24px">
    <x-chart
        id="admin-revenue"
        :title="__('admin.chart_revenue')"
        :subtitle="__('admin.revenue_subtitle')"
        type="bar"
        height="md"
        prefix="$"
        :labels="collect($revenueSeries)->pluck('label')->all()"
        :datasets="[['label' => __('admin.collected'), 'data' => collect($revenueSeries)->pluck('value')->all(), 'color' => '#0F9D74']]" />

    <x-chart
        id="admin-workload"
        :title="__('admin.workload_title')"
        type="doughnut"
        height="md"
        :center-label="__('admin.attention_title')"
        :labels="[__('admin.attention_trials'), __('admin.attention_overdue'), __('admin.attention_messages'), __('admin.attention_tickets')]"
        :datasets="[['label' => __('admin.attention_title'), 'data' => [$trials, $overdue, $unreadMessages, $openTickets]]]" />
</div>

<div class="grid grid-3">
    {{-- System health, re-checked every 30 seconds --}}
    <section class="panel" data-health="{{ route('admin.health') }}">
        <header class="panel-head">
            <div>
                <h2 class="t-4">{{ __('admin.health_title') }}</h2>
                <p class="t-micro muted" style="margin:2px 0 0">{{ __('admin.health_refresh') }}</p>
            </div>
            <span class="live-pill"><span class="dot dot-live"></span>
                <span data-updated-at="{{ now()->getTimestampMs() }}" data-just-now="{{ __('admin.updated_just_now') }}" data-mins-ago="{{ __('admin.updated_mins_ago') }}">{{ __('admin.updated_just_now') }}</span>
            </span>
        </header>
        <div class="panel-body">
            @foreach (['database', 'queue', 'mail', 'integrations', 'storage'] as $service)
                @php $entry = $health[$service]; @endphp
                <div class="list-row" data-service="{{ $service }}">
                    <span class="t-small" style="font-weight:500">{{ __('admin.service_'.$service) }}</span>
                    <div class="row-tight">
                        @if ($service === 'database')<span class="t-micro faint num" data-service-metric>{{ $entry['latency_ms'] }}ms</span>@endif
                        @if ($service === 'queue')<span class="t-micro faint num" data-service-metric data-label="{{ __('admin.pending') }}">{{ $entry['pending'] }} {{ __('admin.pending') }}</span>@endif
                        @if ($service === 'integrations')<span class="t-micro faint num" data-service-metric>{{ $entry['errored'] }}/{{ $entry['total'] }}</span>@endif
                        <span data-ok="{{ __('admin.health_ok') }}" data-warn="{{ __('admin.health_warn') }}" style="display:contents">
                            <x-status :status="$entry['status']" />
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Newest accounts --}}
    <section class="panel">
        <header class="panel-head">
            <h2 class="t-4">{{ __('admin.recent_users') }}</h2>
            <a href="{{ route('admin.users.index') }}" class="btn btn-quiet btn-sm">{{ __('common.view_all') }}</a>
        </header>
        <div class="panel-body">
            @foreach ($recentUsers as $person)
                <a href="{{ route('admin.users.show', $person) }}" class="list-row">
                    <div class="row-tight" style="gap:12px;min-width:0">
                        @if ($person->avatar_path)
                            <img src="{{ $person->avatar_url }}" alt="" class="avatar">
                        @else
                            <span class="avatar avatar-initials">{{ $person->initials }}</span>
                        @endif
                        <div style="min-width:0">
                            <div class="t-small" style="font-weight:600">{{ $person->name }}</div>
                            <div class="t-micro faint" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $person->company ?: $person->email }}</div>
                        </div>
                    </div>
                    <x-status :status="$person->status" />
                </a>
            @endforeach
        </div>
    </section>

    {{-- What people did --}}
    <section class="panel">
        <header class="panel-head">
            <h2 class="t-4">{{ __('admin.recent_activity') }}</h2>
            <a href="{{ route('admin.system.activity') }}" class="btn btn-quiet btn-sm">{{ __('common.view_all') }}</a>
        </header>
        <div class="panel-body timeline">
            @foreach ($recentActivity as $entry)
                <div class="timeline-item">
                    <span class="timeline-pip"></span>
                    <div>
                        <div class="t-small">{{ $entry->description }}</div>
                        <div class="t-micro faint">{{ $entry->user?->name ?? __('admin.system') }} · {{ $entry->created_at->diffForHumans() }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
