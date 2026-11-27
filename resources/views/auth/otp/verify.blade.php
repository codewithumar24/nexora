@extends('layouts.auth')
@section('title', __('auth.otp_verify_title'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', ['icon' => 'shield', 'tone' => 'positive', 'title' => __('auth.otp_verify_headline'), 'body' => __('auth.otp_verify_sent_to', [
        'target' => $channel === 'sms' ? mask_phone($identifier) : mask_email($identifier),
    ])])

    <form method="POST" action="{{ route('login.otp.check') }}" class="stack" data-pending>
        @csrf
        <input type="hidden" name="code" id="otpValue">

        <div class="field">
            <label class="label" for="otp0">{{ __('auth.six_digit_code') }}</label>
            <div class="otp" data-otp="otpValue">
                @for ($i = 0; $i < 6; $i++)
                    <input id="otp{{ $i }}" class="input num" type="text" inputmode="numeric" maxlength="1"
                           autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                           aria-label="{{ __('auth.digit_n', ['n' => $i + 1]) }}" placeholder=" ">
                @endfor
            </div>
            @error('code')<p class="error-text">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('auth.verifying') }}">
            {{ __('auth.verify_and_sign_in') }}
        </button>
    </form>

    <form method="POST" action="{{ route('login.otp.resend') }}">
        @csrf
        <button type="submit" class="btn btn-quiet btn-block btn-sm">{{ __('auth.resend_code') }}</button>
    </form>

    <p class="t-small faint" style="text-align:center;margin:0">
        {{ __('auth.code_expires_in', ['minutes' => config('nexora.auth.otp_ttl_minutes')]) }}
    </p>
</div>
@endsection
