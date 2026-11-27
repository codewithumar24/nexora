@extends('layouts.app')
@section('title', __('nav.security'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.security_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.security_subheadline') }}</p>
    </div>
@endsection

@section('content')
<div class="grid grid-4" style="margin-bottom:24px">
    @foreach ([
        [__('admin.failed_24h'), $summary['failed_24h'], $summary['failed_24h'] > 20],
        [__('admin.locked_accounts'), $summary['locked_users'], $summary['locked_users'] > 0],
        [__('admin.two_factor_users'), $summary['two_factor'], false],
        [__('admin.two_factor_coverage'), round(($summary['two_factor'] / max($summary['total_users'], 1)) * 100).'%', false],
    ] as [$label, $value, $alarming])
        <div class="panel kpi">
            <div class="kpi-label">{{ $label }}</div>
            <div class="kpi-value num" style="{{ $alarming ? 'color:var(--signal)' : '' }}">{{ is_numeric($value) ? number_format($value) : $value }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-sidebar" style="align-items:start">
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('admin.failed_sign_ins') }}</h2></header>
        <div class="table-wrap">
            <table class="table table-compact">
                <thead><tr><th>{{ __('security.when') }}</th><th>{{ __('auth.email') }}</th><th>{{ __('admin.ip') }}</th>
                           <th>{{ __('security.device') }}</th><th>{{ __('admin.reason') }}</th></tr></thead>
                <tbody>
                    @forelse ($failed as $attempt)
                        <tr>
                            <td class="t-micro">{{ $attempt->created_at->translatedFormat('j M, H:i') }}</td>
                            <td class="t-micro">{{ $attempt->email ?? $attempt->user?->email }}</td>
                            <td class="t-micro num">{{ $attempt->ip_address }}</td>
                            <td class="t-micro">{{ $attempt->browser }} · {{ $attempt->platform }}</td>
                            <td><span class="badge badge-signal">{{ $attempt->failure_reason ?? __('security.failed') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty :title="__('admin.no_failed_logins')" :body="__('admin.no_failed_logins_body')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($failed->hasPages())<div class="panel-foot">{{ $failed->links('partials.pagination') }}</div>@endif
    </section>

    <aside class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('admin.top_offending_ips') }}</h2></header>
        <div class="panel-body stack-s">
            @forelse ($topIps as $entry)
                <div class="spread" style="padding-block:7px;border-bottom:1px solid var(--rule)">
                    <span class="t-small num">{{ $entry->ip_address }}</span>
                    <span class="badge badge-signal">{{ $entry->attempts }}</span>
                </div>
            @empty
                <p class="t-small muted">{{ __('admin.no_offending_ips') }}</p>
            @endforelse
        </div>
    </aside>
</div>
@endsection
