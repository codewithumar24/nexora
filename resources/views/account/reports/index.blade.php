@extends('layouts.app')
@section('title', __('nav.reports'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('reports.headline') }}</h1>
        <p class="muted t-small">{{ __('reports.subheadline') }}</p>
    </div>
    <button class="btn btn-primary" data-modal-open="reportModal">{{ __('reports.new_report') }}</button>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('reports.generated') }}</h2></header>

        @if ($reports->isEmpty())
            <div class="panel-body">
                <x-empty :title="__('reports.empty_title')" :body="__('reports.empty_body')">
                    <x-slot:action><button class="btn btn-primary btn-sm" data-modal-open="reportModal">{{ __('reports.new_report') }}</button></x-slot:action>
                </x-empty>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('reports.name') }}</th>
                            <th>{{ __('reports.type') }}</th>
                            <th>{{ __('reports.period') }}</th>
                            <th>{{ __('common.status') }}</th>
                            <th>{{ __('reports.size') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td>
                                    <div class="t-small" style="font-weight:600">{{ $report->name }}</div>
                                    <div class="t-micro faint">{{ $report->created_at->diffForHumans() }} · {{ $report->user?->name }}</div>
                                </td>
                                <td class="t-micro">{{ __('reports.type_'.$report->type) }}</td>
                                <td class="t-micro">{{ __('dashboard.range_'.$report->range, [], null) ?: $report->range }}</td>
                                <td><x-status :status="$report->status" /></td>
                                <td class="t-micro num-cell">{{ $report->humanSize() }}</td>
                                <td class="num-cell">
                                    <div class="row-tight" style="justify-content:flex-end">
                                        @if ($report->isReady())
                                            <a href="{{ route('account.reports.download', $report) }}" class="btn btn-outline btn-sm">{{ __('common.download') }}</a>
                                        @endif
                                        <form method="POST" action="{{ route('account.reports.destroy', $report) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-quiet btn-sm" data-confirm="{{ __('reports.delete_confirm') }}">{{ __('common.delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel-foot">{{ $reports->links('partials.pagination') }}</div>
        @endif
    </section>

    <aside class="stack">
        <section class="panel">
            <header class="panel-head">
                <h2 class="t-4">{{ __('reports.schedules') }}</h2>
                <button class="btn btn-outline btn-sm" data-modal-open="scheduleModal">{{ __('common.add') }}</button>
            </header>

            <div class="panel-body stack-s">
                @forelse ($schedules as $schedule)
                    <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                        <div>
                            <div class="t-small" style="font-weight:600">{{ $schedule->name }}</div>
                            <div class="t-micro faint">
                                {{ __('reports.frequency_'.$schedule->frequency) }} · {{ $schedule->send_at }} ·
                                {{ trans_choice('reports.recipients', count($schedule->recipients), ['count' => count($schedule->recipients)]) }}
                            </div>
                            @if ($schedule->next_run_at)
                                <div class="t-micro faint">{{ __('reports.next_run', ['when' => $schedule->next_run_at->diffForHumans()]) }}</div>
                            @endif
                        </div>
                        <div class="row-tight">
                            <form method="POST" action="{{ route('account.reports.schedules.toggle', $schedule) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-quiet btn-sm">{{ $schedule->is_active ? __('common.pause') : __('common.resume') }}</button>
                            </form>
                            <form method="POST" action="{{ route('account.reports.schedules.destroy', $schedule) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-quiet btn-sm" data-confirm="{{ __('reports.schedule_delete_confirm') }}">&times;</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="t-small muted">{{ __('reports.no_schedules') }}</p>
                @endforelse
            </div>
        </section>
    </aside>
</div>

<div class="overlay" id="reportModal" role="dialog" aria-modal="true" aria-labelledby="reportModalTitle">
    <form method="POST" action="{{ route('account.reports.store') }}" class="modal" data-pending>
        @csrf
        <div class="modal-head"><h2 class="t-3" id="reportModalTitle">{{ __('reports.new_report') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="name" :label="__('reports.name')" required id="reportName" :placeholder="__('reports.name_placeholder')" />
            <div class="grid grid-2" style="gap:16px">
                <x-field name="type" :label="__('reports.type')" required id="reportType"
                         :options="['summary' => __('reports.type_summary'), 'revenue' => __('reports.type_revenue'), 'cohort' => __('reports.type_cohort'), 'funnel' => __('reports.type_funnel')]" />
                <x-field name="range" :label="__('reports.period')" required id="reportRange"
                         :options="['7d' => __('dashboard.range_7d'), '30d' => __('dashboard.range_30d'), '90d' => __('dashboard.range_90d'), '1y' => __('dashboard.range_1y')]" :value="'30d'" />
            </div>
            <x-field name="format" :label="__('reports.format')" required id="reportFormat"
                     :options="['pdf' => 'PDF', 'csv' => 'CSV', 'xlsx' => 'Excel', 'html' => 'HTML']" :value="'pdf'" />
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary" data-pending="{{ __('reports.generating') }}">{{ __('reports.generate') }}</button>
        </div>
    </form>
</div>

<div class="overlay" id="scheduleModal" role="dialog" aria-modal="true" aria-labelledby="scheduleModalTitle">
    <form method="POST" action="{{ route('account.reports.schedules.store') }}" class="modal" data-pending>
        @csrf
        <div class="modal-head"><h2 class="t-3" id="scheduleModalTitle">{{ __('reports.new_schedule') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="name" :label="__('reports.name')" required id="scheduleName" />
            <div class="grid grid-2" style="gap:16px">
                <x-field name="report_type" :label="__('reports.type')" required id="scheduleType"
                         :options="['summary' => __('reports.type_summary'), 'revenue' => __('reports.type_revenue'), 'cohort' => __('reports.type_cohort'), 'funnel' => __('reports.type_funnel')]" />
                <x-field name="frequency" :label="__('reports.frequency')" required id="scheduleFrequency"
                         :options="['daily' => __('reports.frequency_daily'), 'weekly' => __('reports.frequency_weekly'), 'monthly' => __('reports.frequency_monthly'), 'quarterly' => __('reports.frequency_quarterly')]" :value="'weekly'" />
            </div>
            <div class="grid grid-2" style="gap:16px">
                <x-field name="send_at" type="time" :label="__('reports.send_at')" required id="scheduleTime" :value="'08:00'" />
                <x-field name="format" :label="__('reports.format')" required id="scheduleFormat"
                         :options="['pdf' => 'PDF', 'csv' => 'CSV', 'xlsx' => 'Excel']" :value="'pdf'" />
            </div>
            <div class="field">
                <label class="label" for="recipient0">{{ __('reports.recipients_label') }}</label>
                <input id="recipient0" class="input" type="email" name="recipients[]" required value="{{ auth()->user()->email }}">
                <input class="input" type="email" name="recipients[]" placeholder="{{ __('reports.recipient_placeholder') }}" style="margin-top:8px">
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
