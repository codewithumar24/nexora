@extends('layouts.auth')
@section('title', __('auth.two_factor_title'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', ['icon' => 'shield', 'tone' => 'positive', 'title' => __('auth.two_factor_headline'), 'body' => $channel === 'totp' ? __('auth.two_factor_totp_body') : __('auth.two_factor_sent_body')])

    <form method="POST" action="{{ route('two-factor.verify') }}" class="stack" data-pending>
        @csrf

        <x-field name="code" :label="__('auth.verification_code')" required autofocus
                 autocomplete="one-time-code" inputmode="numeric"
                 :hint="__('auth.recovery_code_hint')" />

        <label class="check">
            <input type="checkbox" name="trust_device" value="1">
            <span>{{ __('auth.trust_this_device') }}</span>
        </label>

        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('auth.verifying') }}">
            {{ __('common.continue') }}
        </button>
    </form>

    @if ($channel !== 'totp')
        <form method="POST" action="{{ route('two-factor.resend') }}">
            @csrf
            <button type="submit" class="btn btn-quiet btn-block btn-sm">{{ __('auth.resend_code') }}</button>
        </form>
    @endif

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-quiet btn-block btn-sm">{{ __('auth.use_a_different_account') }}</button>
    </form>
</div>
@endsection
