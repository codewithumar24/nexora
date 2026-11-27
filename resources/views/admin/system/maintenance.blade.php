@extends('layouts.app')
@section('title', __('nav.maintenance'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.maintenance_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.maintenance_subheadline') }}</p>
    </div>
@endsection

@section('content')
<div class="grid grid-2" style="align-items:start">
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('admin.tasks') }}</h2></header>
        <div class="panel-body stack-s">
            @foreach ([
                'cache'       => [__('admin.task_cache'), __('admin.task_cache_hint')],
                'config'      => [__('admin.task_config'), __('admin.task_config_hint')],
                'route'       => [__('admin.task_route'), __('admin.task_route_hint')],
                'view'        => [__('admin.task_view'), __('admin.task_view_hint')],
                'queue_retry' => [__('admin.task_queue_retry'), __('admin.task_queue_retry_hint')],
                'queue_flush' => [__('admin.task_queue_flush'), __('admin.task_queue_flush_hint')],
                'prune'       => [__('admin.task_prune'), __('admin.task_prune_hint')],
            ] as $task => [$taskLabel, $taskHint])
                <form method="POST" action="{{ route('admin.system.maintenance.run') }}"
                      class="spread" style="padding-block:10px;border-bottom:1px solid var(--rule)">
                    @csrf
                    <input type="hidden" name="task" value="{{ $task }}">
                    <div>
                        <div class="t-small" style="font-weight:600">{{ $taskLabel }}</div>
                        <div class="t-micro faint">{{ $taskHint }}</div>
                    </div>
                    <button class="btn btn-outline btn-sm"
                            @if (in_array($task, ['queue_flush', 'prune'])) data-confirm="{{ __('admin.task_confirm') }}" @endif>
                        {{ __('admin.run') }}
                    </button>
                </form>
            @endforeach
        </div>
    </section>

    <aside class="stack">
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ __('admin.queue_state') }}</h2></header>
            <div class="panel-body grid grid-2">
                <div class="kpi" style="padding:0">
                    <div class="kpi-label">{{ __('admin.pending_jobs') }}</div>
                    <div class="kpi-value num">{{ number_format($queue['pending']) }}</div>
                </div>
                <div class="kpi" style="padding:0">
                    <div class="kpi-label">{{ __('admin.failed_jobs') }}</div>
                    <div class="kpi-value num" style="{{ $queue['failed'] > 0 ? 'color:var(--signal)' : '' }}">{{ number_format($queue['failed']) }}</div>
                </div>
            </div>
        </section>

        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ __('admin.table_sizes') }}</h2></header>
            <div class="panel-body stack-s">
                @foreach ($sizes as $table => $count)
                    <div class="spread" style="padding-block:6px;border-bottom:1px solid var(--rule)">
                        <span class="t-small">{{ str_replace('_', ' ', $table) }}</span>
                        <span class="t-small num">{{ number_format($count) }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="callout callout-caution">
            <p class="t-small" style="margin:0">{{ __('admin.maintenance_notice') }}</p>
        </div>
    </aside>
</div>
@endsection
