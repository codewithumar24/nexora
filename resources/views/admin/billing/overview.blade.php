@extends('layouts.app')
@section('title', __('admin.billing_headline'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.billing_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.billing_subheadline') }}</p>
    </div>
    <div class="segmented" role="group">
        @foreach (['7d', '30d', '90d', '1y'] as $option)
            <a href="{{ route('admin.billing.overview', ['range' => $option]) }}"
               class="btn btn-sm {{ $range === $option ? 'btn-primary' : 'btn-quiet' }}">{{ __('dashboard.range_'.$option) }}</a>
        @endforeach
    </div>
@endsection

@section('content')
<div class="grid grid-4" style="margin-bottom:24px">
    @foreach ([
        [__('admin.mrr'), currency_format($mrr)],
        [__('admin.arr'), currency_format((float) $arr)],
        [__('admin.collected_in_period'), currency_format($collected)],
        [__('admin.outstanding'), currency_format($outstanding)],
    ] as [$label, $value])
        <div class="panel kpi"><div class="kpi-label">{{ $label }}</div><div class="kpi-value num">{{ $value }}</div></div>
    @endforeach
</div>

<div class="grid grid-2" style="margin-bottom:24px">
    <x-chart id="plan-mix" :title="__('admin.plan_mix')" type="doughnut" height="md"
        :labels="$byPlan->pluck('name')->all()"
        :datasets="[['label' => __('admin.active_subscriptions'), 'data' => $byPlan->pluck('subscriptions_count')->all()]]" />

    <section class="panel">
        <header class="panel-head">
            <h2 class="t-4">{{ __('admin.trials_in_flight') }}</h2>
            <a href="{{ route('admin.billing.subscriptions', ['status' => 'trialing']) }}" class="btn btn-quiet btn-sm">{{ __('common.view_all') }}</a>
        </header>
        <div class="panel-body stack-s">
            @forelse ($trials as $trial)
                <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                    <div>
                        <div class="t-small" style="font-weight:600">{{ $trial->user?->name }}</div>
                        <div class="t-micro faint">{{ $trial->plan?->name }} · {{ $trial->user?->company }}</div>
                    </div>
                    <span class="badge badge-caution">
                        {{ __('billing.trial_days_left', ['days' => max(0, (int) now()->diffInDays($trial->trial_ends_at, false))]) }}
                    </span>
                </div>
            @empty
                <p class="t-small muted">{{ __('admin.no_trials') }}</p>
            @endforelse
        </div>
    </section>
</div>

<section class="panel">
    <header class="panel-head">
        <h2 class="t-4">{{ __('admin.recent_invoices') }}</h2>
        <div class="row-tight">
            @if ($overdueCount)
                <a href="{{ route('admin.billing.invoices', ['overdue' => 1]) }}" class="badge badge-signal">
                    {{ trans_choice('admin.overdue_count', $overdueCount, ['count' => $overdueCount]) }}
                </a>
            @endif
            <a href="{{ route('admin.billing.invoices') }}" class="btn btn-quiet btn-sm">{{ __('common.view_all') }}</a>
        </div>
    </header>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('billing.invoice') }}</th><th>{{ __('admin.person') }}</th><th>{{ __('billing.issued') }}</th><th class="num-cell">{{ __('billing.amount') }}</th><th>{{ __('common.status') }}</th></tr></thead>
            <tbody>
                @foreach ($recentInvoices as $invoice)
                    <tr>
                        <td><a href="{{ route('admin.billing.invoices.show', $invoice) }}" class="num t-small">{{ $invoice->number }}</a></td>
                        <td class="t-micro">{{ $invoice->user?->name }}</td>
                        <td class="t-micro">{{ $invoice->issued_on->translatedFormat('j M Y') }}</td>
                        <td class="num-cell">{{ currency_format((float) $invoice->total, $invoice->currency) }}</td>
                        <td><x-status :status="$invoice->isOverdue() ? 'overdue' : $invoice->status" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
