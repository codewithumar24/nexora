@extends('layouts.app')
@section('title', __('nav.alerts'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('alerts.headline') }}</h1>
        <p class="muted t-small">{{ __('alerts.subheadline') }}</p>
    </div>
    <button class="btn btn-primary" data-modal-open="ruleModal">{{ __('alerts.new_rule') }}</button>
@endsection

@section('content')
<div class="grid grid-3" style="margin-bottom:24px">
    @foreach (['critical' => 'signal', 'warning' => 'caution', 'info' => 'brand'] as $severity => $tone)
        <div class="panel kpi">
            <div class="kpi-label">{{ __('alerts.severity_'.$severity) }}</div>
            <div class="kpi-value num" style="color:var(--{{ $tone === 'brand' ? 'brand' : $tone }})">{{ $counts[$severity] }}</div>
            <div class="t-micro faint">{{ __('alerts.unresolved') }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-sidebar" style="align-items:start">
    <section class="panel">
        <header class="panel-head">
            <h2 class="t-4">{{ __('alerts.recent') }}</h2>
            <form method="GET" class="row-tight">
                <select class="select t-small" name="severity" style="width:auto;padding-block:6px" data-auto-submit>
                    <option value="">{{ __('alerts.all_severities') }}</option>
                    @foreach (['critical', 'warning', 'info'] as $option)
                        <option value="{{ $option }}" @selected(request('severity') === $option)>{{ __('alerts.severity_'.$option) }}</option>
                    @endforeach
                </select>
                <select class="select t-small" name="category" style="width:auto;padding-block:6px" data-auto-submit>
                    <option value="">{{ __('alerts.all_categories') }}</option>
                    @foreach (['metric', 'billing', 'security', 'system'] as $option)
                        <option value="{{ $option }}" @selected(request('category') === $option)>{{ __('alerts.category_'.$option) }}</option>
                    @endforeach
                </select>
            </form>
        </header>

        <div class="panel-body">
            @forelse ($alerts as $alert)
                <article class="spread" style="padding-block:14px;border-bottom:1px solid var(--rule);align-items:flex-start">
                    <div style="min-width:0">
                        <div class="row-tight">
                            <span class="badge badge-{{ $alert->severity === 'critical' ? 'signal' : ($alert->severity === 'warning' ? 'caution' : 'brand') }}">
                                {{ __('alerts.severity_'.$alert->severity) }}
                            </span>
                            <span class="t-small" style="font-weight:600">{{ $alert->title }}</span>
                        </div>
                        <p class="t-small muted" style="margin:6px 0 0">{{ $alert->body }}</p>
                        <p class="t-micro faint" style="margin:4px 0 0">
                            {{ $alert->created_at->diffForHumans() }}
                            @if ($alert->acknowledged_at) · {{ __('alerts.acknowledged_by', ['name' => $alert->acknowledger?->name]) }} @endif
                        </p>
                    </div>

                    <div class="row-tight">
                        @if (! $alert->acknowledged_at)
                            <form method="POST" action="{{ route('account.alerts.acknowledge', $alert) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-outline btn-sm">{{ __('alerts.acknowledge') }}</button>
                            </form>
                        @endif
                        @if (! $alert->resolved_at)
                            <form method="POST" action="{{ route('account.alerts.resolve', $alert) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-quiet btn-sm">{{ __('alerts.resolve') }}</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <x-empty :title="__('alerts.empty_title')" :body="__('alerts.empty_body')" />
            @endforelse
        </div>

        @if ($alerts->hasPages())<div class="panel-foot">{{ $alerts->links('partials.pagination') }}</div>@endif
    </section>

    <aside class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('alerts.rules') }}</h2></header>
        <div class="panel-body stack-s">
            @forelse ($rules as $rule)
                <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                    <div style="min-width:0">
                        <div class="t-small" style="font-weight:600">{{ $rule->name }}</div>
                        <div class="t-micro faint">
                            {{ $rule->metric?->name }} {{ __('alerts.operator_'.$rule->operator) }}
                            {{ $rule->metric?->display((float) $rule->threshold) }}
                        </div>
                    </div>
                    <div class="row-tight">
                        <form method="POST" action="{{ route('account.alerts.rules.toggle', $rule) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-quiet btn-sm">{{ $rule->is_active ? __('common.pause') : __('common.resume') }}</button>
                        </form>
                        <form method="POST" action="{{ route('account.alerts.rules.destroy', $rule) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-quiet btn-sm" data-confirm="{{ __('alerts.rule_delete_confirm') }}">&times;</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="t-small muted">{{ __('alerts.no_rules') }}</p>
            @endforelse
        </div>
    </aside>
</div>

<div class="overlay" id="ruleModal" role="dialog" aria-modal="true" aria-labelledby="ruleModalTitle">
    <form method="POST" action="{{ route('account.alerts.rules.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="ruleModalTitle">{{ __('alerts.new_rule') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="name" :label="__('alerts.rule_name')" required id="ruleName" :placeholder="__('alerts.rule_name_placeholder')" />
            <x-field name="metric_id" :label="__('alerts.metric')" required id="ruleMetric"
                     :options="$metrics->pluck('name', 'id')->all()" />
            <div class="grid grid-3" style="gap:12px">
                <x-field name="operator" :label="__('alerts.condition')" required id="ruleOperator"
                         :options="['gt' => __('alerts.operator_gt'), 'lt' => __('alerts.operator_lt'), 'change_pct' => __('alerts.operator_change_pct')]" />
                <x-field name="threshold" type="number" step="any" :label="__('alerts.threshold')" required id="ruleThreshold" />
                <x-field name="window" :label="__('alerts.window')" required id="ruleWindow"
                         :options="['1d' => __('alerts.window_1d'), '7d' => __('alerts.window_7d'), '30d' => __('alerts.window_30d')]" />
            </div>
            <div class="field">
                <span class="label">{{ __('alerts.notify_via') }}</span>
                @foreach (['email' => __('alerts.channel_email'), 'in_app' => __('alerts.channel_in_app'), 'sms' => __('alerts.channel_sms')] as $channel => $channelLabel)
                    <label class="check"><input type="checkbox" name="channels[]" value="{{ $channel }}" @checked($channel === 'email')><span>{{ $channelLabel }}</span></label>
                @endforeach
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('alerts.create_rule') }}</button>
        </div>
    </form>
</div>
@endsection
