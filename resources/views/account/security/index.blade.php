@extends('layouts.app')
@section('title', __('nav.security'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('security.headline') }}</h1>
        <p class="muted t-small">{{ __('security.subheadline') }}</p>
    </div>
@endsection

@section('content')

@if (session('recovery_codes'))
    <div class="callout callout-caution" style="margin-bottom:24px">
        <h3 class="t-4" style="margin-bottom:8px">{{ __('security.recovery_codes_title') }}</h3>
        <p class="t-small">{{ __('security.recovery_codes_body') }}</p>
        <div class="grid grid-4" style="gap:8px;margin-block:12px">
            @foreach (session('recovery_codes') as $code)
                <code class="num" style="padding:6px 10px;background:var(--surface);border:1px solid var(--rule);border-radius:3px">{{ $code }}</code>
            @endforeach
        </div>
        <button class="btn btn-outline btn-sm" data-copy="{{ implode("\n", session('recovery_codes')) }}">{{ __('security.copy_codes') }}</button>
    </div>
@endif

@if (session('new_token'))
    <div class="callout callout-positive" style="margin-bottom:24px">
        <h3 class="t-4" style="margin-bottom:8px">{{ __('security.token_created_title') }}</h3>
        <p class="t-small">{{ __('security.token_created_body') }}</p>
        <div class="row-tight" style="margin-top:10px">
            <input class="input num" readonly value="{{ session('new_token') }}" id="newTokenValue">
            <button class="btn btn-primary" data-copy-from="newTokenValue">{{ __('common.copy') }}</button>
        </div>
    </div>
@endif

<div class="grid grid-2" style="align-items:start;gap:24px">

    {{-- Two-factor --}}
    <section class="panel">
        <header class="panel-head">
            <h2 class="t-4">{{ __('security.two_factor_title') }}</h2>
            <x-status :status="$user->usesTwoFactor() ? 'active' : 'pending'" />
        </header>

        <div class="panel-body stack-s">
            @if ($user->usesTwoFactor())
                <p class="t-small muted">{{ __('security.two_factor_on', ['channel' => __('security.channel_'.$user->two_factor_channel)]) }}</p>

                <form method="POST" action="{{ route('account.security.two-factor.recovery') }}" class="stack-s">
                    @csrf
                    <x-field name="current_password" type="password" :label="__('auth.current_password')" required id="regenPassword" />
                    <button class="btn btn-outline btn-sm">{{ __('security.regenerate_codes') }}</button>
                </form>

                <form method="POST" action="{{ route('account.security.two-factor.disable') }}" class="stack-s">
                    @csrf @method('DELETE')
                    <x-field name="current_password" type="password" :label="__('auth.current_password')" required id="disablePassword" />
                    <button class="btn btn-danger btn-sm" data-confirm="{{ __('security.disable_confirm') }}">{{ __('security.disable_two_factor') }}</button>
                </form>
            @else
                <p class="t-small muted">{{ __('security.two_factor_off') }}</p>
                <a href="{{ route('account.security.two-factor') }}" class="btn btn-primary btn-sm">{{ __('security.turn_on_two_factor') }}</a>
            @endif
        </div>
    </section>

    {{-- Connected identities --}}
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('security.connected_title') }}</h2></header>
        <div class="panel-body stack-s">
            @php $providers = ['google' => 'Google', 'github' => 'GitHub', 'linkedin-openid' => 'LinkedIn']; @endphp
            @foreach ($providers as $provider => $label)
                @php $linked = $social->firstWhere('provider', $provider); @endphp
                <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                    <div>
                        <div class="t-small" style="font-weight:600">{{ $label }}</div>
                        <div class="t-micro faint">{{ $linked ? $linked->provider_email : __('security.not_connected') }}</div>
                    </div>
                    @if ($linked)
                        <form method="POST" action="{{ route('account.security.social.destroy', $provider) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-quiet btn-sm">{{ __('security.disconnect') }}</button>
                        </form>
                    @else
                        <a href="{{ route('social.redirect', $provider) }}" class="btn btn-outline btn-sm">{{ __('security.connect') }}</a>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Sign-in history --}}
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('security.history_title') }}</h2></header>
        <div class="table-wrap">
            <table class="table table-compact">
                <thead>
                    <tr>
                        <th>{{ __('security.when') }}</th>
                        <th>{{ __('security.method') }}</th>
                        <th>{{ __('security.device') }}</th>
                        <th>{{ __('common.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $entry)
                        <tr>
                            <td class="t-micro">{{ $entry->created_at->diffForHumans() }}</td>
                            <td class="t-micro">{{ __('security.method_'.$entry->method, [], null) ?: $entry->method }}</td>
                            <td class="t-micro">{{ $entry->browser }} · {{ $entry->platform }}</td>
                            <td>
                                <span class="badge {{ $entry->successful ? 'badge-positive' : 'badge-signal' }}">
                                    {{ $entry->successful ? __('security.succeeded') : __('security.failed') }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Active sessions --}}
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('security.sessions_title') }}</h2></header>
        <div class="panel-body stack-s">
            @foreach ($sessions as $session)
                <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                    <div>
                        <div class="t-small">{{ $session->ip_address }} @if ($session->is_current)<span class="badge badge-positive">{{ __('security.this_device') }}</span>@endif</div>
                        <div class="t-micro faint">{{ Str::limit($session->agent, 60) }} · {{ $session->last_active->diffForHumans() }}</div>
                    </div>
                </div>
            @endforeach

            <form method="POST" action="{{ route('account.security.sessions.end') }}" class="stack-s" style="margin-top:8px">
                @csrf
                <x-field name="current_password" type="password" :label="__('auth.current_password')" required id="sessionsPassword" />
                <button class="btn btn-outline btn-sm">{{ __('security.end_other_sessions') }}</button>
            </form>
        </div>
    </section>

    {{-- Trusted devices --}}
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('security.devices_title') }}</h2></header>
        <div class="panel-body stack-s">
            @forelse ($devices as $device)
                <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                    <div>
                        <div class="t-small">{{ $device->name }}</div>
                        <div class="t-micro faint">{{ __('security.last_used', ['when' => $device->last_used_at?->diffForHumans() ?? '—']) }}</div>
                    </div>
                    <form method="POST" action="{{ route('account.security.devices.forget', $device->id) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-quiet btn-sm">{{ __('security.forget') }}</button>
                    </form>
                </div>
            @empty
                <p class="t-small muted">{{ __('security.no_devices') }}</p>
            @endforelse
        </div>
    </section>

    {{-- API tokens --}}
    <section class="panel">
        <header class="panel-head">
            <h2 class="t-4">{{ __('security.tokens_title') }}</h2>
            <button class="btn btn-outline btn-sm" data-modal-open="tokenModal">{{ __('security.new_token') }}</button>
        </header>
        <div class="panel-body stack-s">
            @forelse ($tokens as $token)
                <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                    <div>
                        <div class="t-small" style="font-weight:600">{{ $token->name }}</div>
                        <div class="t-micro faint">
                            <code>{{ $token->prefix }}…</code> ·
                            {{ $token->last_used_at ? __('security.last_used', ['when' => $token->last_used_at->diffForHumans()]) : __('security.never_used') }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('account.security.tokens.revoke', $token) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-quiet btn-sm" data-confirm="{{ __('security.revoke_confirm') }}">{{ __('security.revoke') }}</button>
                    </form>
                </div>
            @empty
                <p class="t-small muted">{{ __('security.no_tokens') }}</p>
            @endforelse
        </div>
    </section>
</div>

{{-- New token dialog --}}
<div class="overlay" id="tokenModal" role="dialog" aria-modal="true" aria-labelledby="tokenModalTitle">
    <form method="POST" action="{{ route('account.security.tokens.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="tokenModalTitle">{{ __('security.new_token') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="name" :label="__('security.token_name')" required :placeholder="__('security.token_name_placeholder')" id="tokenName" />
            <div class="field">
                <span class="label">{{ __('security.token_abilities') }}</span>
                @foreach (['metrics.read' => __('security.ability_read'), 'metrics.write' => __('security.ability_write')] as $ability => $abilityLabel)
                    <label class="check">
                        <input type="checkbox" name="abilities[]" value="{{ $ability }}" @checked($ability === 'metrics.read')>
                        <span>{{ $abilityLabel }}</span>
                    </label>
                @endforeach
            </div>
            <x-field name="expires_in" type="number" :label="__('security.token_expiry')" :value="90"
                     :hint="__('security.token_expiry_hint')" min="1" max="365" id="tokenExpiry" />
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('security.create_token') }}</button>
        </div>
    </form>
</div>
@endsection
