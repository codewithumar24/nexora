@extends('layouts.app')
@section('title', $user->name)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.users.index') }}">{{ __('nav.users') }}</a><span aria-hidden="true">/</span></nav>
        <div class="row-tight">
            @if ($user->avatar_path)
                <img src="{{ $user->avatar_url }}" alt="" class="avatar avatar-lg">
            @else
                <span class="avatar avatar-lg avatar-initials">{{ $user->initials }}</span>
            @endif
            <div>
                <h1 class="t-2">{{ $user->name }}</h1>
                <div class="row-tight" style="margin-top:4px">
                    <x-status :status="$user->status" />
                    @foreach ($user->roles as $role)
                        <span class="badge" style="color:{{ $role->color }}">{{ $role->name }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="row-tight">
        @permission('users.update')
            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-outline">{{ __('common.edit') }}</a>
            <form method="POST" action="{{ route('admin.users.force-reset', $user) }}">
                @csrf
                <button class="btn btn-quiet" data-confirm="{{ __('admin.force_reset_confirm') }}">{{ __('admin.force_password_reset') }}</button>
            </form>
        @endpermission
        @permission('users.suspend')
            @if (! $user->isSuspended())
                <button class="btn btn-danger" data-modal-open="suspendModal">{{ __('admin.suspend') }}</button>
            @endif
        @endpermission
    </div>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <div class="stack">
        {{-- Sign-in history --}}
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ __('security.history_title') }}</h2></header>
            <div class="table-wrap">
                <table class="table table-compact">
                    <thead><tr><th>{{ __('security.when') }}</th><th>{{ __('security.method') }}</th><th>{{ __('security.device') }}</th><th>{{ __('admin.ip') }}</th><th>{{ __('common.status') }}</th></tr></thead>
                    <tbody>
                        @foreach ($logins as $login)
                            <tr>
                                <td class="t-micro">{{ $login->created_at->diffForHumans() }}</td>
                                <td class="t-micro">{{ $login->method }}</td>
                                <td class="t-micro">{{ $login->browser }} · {{ $login->platform }}</td>
                                <td class="t-micro num">{{ $login->ip_address }}</td>
                                <td><span class="badge {{ $login->successful ? 'badge-positive' : 'badge-signal' }}">{{ $login->successful ? __('security.succeeded') : ($login->failure_reason ?: __('security.failed')) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Changes made to this record --}}
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ __('admin.audit_trail') }}</h2></header>
            <div class="panel-body timeline">
                @forelse ($audits as $audit)
                    <div class="timeline-item">
                        <span class="timeline-pip"></span>
                        <div>
                            <div class="t-small">
                                <b>{{ __('admin.event_'.$audit->event) }}</b>
                                @if ($audit->changedKeys())
                                    — {{ implode(', ', $audit->changedKeys()) }}
                                @endif
                            </div>
                            <div class="t-micro faint">{{ $audit->user?->name ?? __('admin.system') }} · {{ $audit->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                @empty
                    <p class="t-small muted">{{ __('admin.no_audit') }}</p>
                @endforelse
            </div>
        </section>
    </div>

    <aside class="stack">
        <section class="panel panel-pad stack-s">
            <h2 class="t-4">{{ __('admin.at_a_glance') }}</h2>
            <dl class="stack-s">
                <div class="stat-row"><dt>{{ __('auth.email') }}</dt><dd class="t-small">{{ $user->email }}</dd></div>
                <div class="stat-row"><dt>{{ __('admin.email_verified') }}</dt><dd class="t-small">{{ $user->hasVerifiedEmail() ? $user->email_verified_at->translatedFormat('j M Y') : __('common.no') }}</dd></div>
                <div class="stat-row"><dt>{{ __('auth.phone') }}</dt><dd class="t-small">{{ $user->phone ?: '—' }}</dd></div>
                <div class="stat-row"><dt>{{ __('auth.company') }}</dt><dd class="t-small">{{ $user->company ?: '—' }}</dd></div>
                <div class="stat-row"><dt>{{ __('admin.registered') }}</dt><dd class="t-small">{{ $user->created_at->translatedFormat('j M Y') }}</dd></div>
                <div class="stat-row"><dt>{{ __('admin.sign_ins') }}</dt><dd class="t-small num">{{ number_format($user->login_count) }}</dd></div>
                <div class="stat-row"><dt>{{ __('security.two_factor_title') }}</dt><dd class="t-small">{{ $user->usesTwoFactor() ? __('security.channel_'.$user->two_factor_channel) : __('common.off') }}</dd></div>
            </dl>
        </section>

        @if ($subscription)
            <section class="panel panel-pad stack-s">
                <h2 class="t-4">{{ __('nav.billing') }}</h2>
                <div class="display" style="font-size:1.25rem">{{ $subscription->plan->name }}</div>
                <div class="t-small muted">
                    {{ currency_format((float) $subscription->amount, $subscription->currency) }} / {{ __('billing.interval_'.$subscription->interval) }}
                </div>
                <x-status :status="$subscription->status" />
                @if ($subscription->current_period_end)
                    <p class="t-micro faint">{{ __('billing.renews_on', ['date' => $subscription->current_period_end->translatedFormat('j M Y')]) }}</p>
                @endif
            </section>
        @endif

        @if ($invoices->isNotEmpty())
            <section class="panel">
                <header class="panel-head"><h2 class="t-4">{{ __('billing.invoices') }}</h2></header>
                <div class="panel-body stack-s">
                    @foreach ($invoices as $invoice)
                        <a href="{{ route('admin.billing.invoices.show', $invoice) }}" class="spread" style="padding-block:6px;border-bottom:1px solid var(--rule)">
                            <span class="t-micro num">{{ $invoice->number }}</span>
                            <span class="row-tight">
                                <span class="t-micro num">{{ currency_format((float) $invoice->total, $invoice->currency) }}</span>
                                <x-status :status="$invoice->status" />
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </aside>
</div>

<div class="overlay" id="suspendModal" role="dialog" aria-modal="true" aria-labelledby="suspendTitle">
    <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="suspendTitle">{{ __('admin.suspend_title', ['name' => $user->name]) }}</h2></div>
        <div class="modal-body stack">
            <p class="t-small muted">{{ __('admin.suspend_body') }}</p>
            <x-field name="reason" type="textarea" :label="__('admin.suspension_reason')" required rows="3" id="suspendReason" />
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-danger">{{ __('admin.suspend') }}</button>
        </div>
    </form>
</div>
@endsection
