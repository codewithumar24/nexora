@extends('layouts.app')
@section('title', $report->name)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('account.reports.index') }}">{{ __('nav.reports') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ $report->name }}</h1>
        <div class="row-tight">
            <x-status :status="$report->status" />
            <span class="t-micro faint">{{ $report->created_at->translatedFormat('j M Y, H:i') }}</span>
        </div>
    </div>
    @if ($report->isReady())
        <a href="{{ route('account.reports.download', $report) }}" class="btn btn-primary">{{ __('common.download') }}</a>
    @endif
@endsection

@section('content')
@if ($report->status === 'ready')
    <div class="panel panel-body">
        <p class="t-small muted">{{ __('reports.ready_body', ['when' => $report->generated_at?->diffForHumans()]) }}</p>
    </div>
@elseif ($report->status === 'failed')
    <div class="callout callout-signal">
        <h2 class="t-4">{{ __('reports.failed_title') }}</h2>
        <p class="t-small">{{ $report->error_message ?: __('reports.failed_body') }}</p>
    </div>
@else
    <div class="callout">
        <h2 class="t-4">{{ __('reports.working_title') }}</h2>
        <p class="t-small">{{ __('reports.working_body') }}</p>
    </div>
    @push('scripts')<script>setTimeout(() => location.reload(), 6000);</script>@endpush
@endif
@endsection
