@extends('layouts.auth')
@section('title', __('auth.login_title') . ' — ' . config('nexora.brand.name'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', [
        'icon'  => 'key',
        'title' => __('auth.login_headline'),
        'body'  => __('auth.login_subheadline'),
    ])

    @if (session('status'))
        <div class="callout callout-positive">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="stack" data-pending>
        @csrf

        <x-field name="email" type="email" icon="mail" :label="__('auth.email')" required
                 autocomplete="username" autofocus placeholder="you@company.com" />

        <div class="field">
            <div class="spread">
                <label class="label" for="password">{{ __('auth.password') }} <span aria-hidden="true" style="color:var(--signal)">*</span></label>
                <a href="{{ route('password.request') }}" class="t-micro link">{{ __('auth.forgot') }}</a>
            </div>
            <div class="input-wrap has-icon">
                <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 118 0v3"/></svg>
                <input id="password" class="input" type="password" name="password" required autocomplete="current-password"
                       placeholder="••••••••••" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                <button type="button" class="pw-toggle" aria-pressed="false" aria-controls="password"
                        aria-label="{{ __('auth.show_password') }}" data-show="{{ __('auth.show_password') }}" data-hide="{{ __('auth.hide_password') }}">
                    <svg class="eye-on" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="eye-off" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10 10 0 0112 5c6.4 0 10 7 10 7a17 17 0 01-3.2 4.2M6.6 6.6A17 17 0 002 12s3.6 7 10 7a9.7 9.7 0 005.4-1.6M9.9 9.9a3 3 0 004.2 4.2"/></svg>
                </button>
            </div>
            @error('password')<p class="error-text">{{ $message }}</p>@enderror
        </div>

        <label class="check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>{{ __('auth.remember_me', ['days' => config('nexora.auth.remember_days')]) }}</span>
        </label>

        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('auth.signing_in') }}">
            {{ __('auth.sign_in') }}
            <svg class="arrow" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </form>

    @if (config('nexora.auth.methods.magic_link') || config('nexora.auth.methods.otp') || config('nexora.auth.methods.social'))
        <div class="auth-divider">{{ __('auth.other_ways') }}</div>
    @endif

    @if (config('nexora.auth.methods.magic_link') || config('nexora.auth.methods.otp'))
        <div class="method-row">
            @if (config('nexora.auth.methods.magic_link'))
                <a href="{{ route('login.magic') }}" class="method-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7l8 6 8-6"/></svg>
                    {{ __('auth.email_me_a_link') }}
                </a>
            @endif
            @if (config('nexora.auth.methods.otp'))
                <a href="{{ route('login.otp') }}" class="method-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="3"/><path d="M7 12h.01M10.5 12h.01M14 12h.01M17.5 12h.01"/></svg>
                    {{ __('auth.use_a_code') }}
                </a>
            @endif
        </div>
    @endif

    @if (config('nexora.auth.methods.social'))
        @include('partials.social-buttons')
    @endif

    <p class="muted" style="text-align:center;margin:0">
        {{ __('auth.no_account') }}
        <a href="{{ route('register') }}" class="link">{{ __('auth.create_one') }}</a>
    </p>
</div>
@endsection
