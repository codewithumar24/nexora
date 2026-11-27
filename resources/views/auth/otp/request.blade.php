@extends('layouts.auth')
@section('title', __('auth.otp_title'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', ['icon' => 'code', 'title' => __('auth.otp_headline'), 'body' => __('auth.otp_subheadline')])

    <form method="POST" action="{{ route('login.otp.send') }}" class="stack" data-pending>
        @csrf

        <div class="segmented" role="group" aria-label="{{ __('auth.delivery_channel') }}" style="width:100%;display:flex">
            <button type="button" class="channel-btn" data-channel="email" aria-pressed="true" style="flex:1">{{ __('auth.by_email') }}</button>
            <button type="button" class="channel-btn" data-channel="sms" aria-pressed="false" style="flex:1">{{ __('auth.by_sms') }}</button>
        </div>
        <input type="hidden" name="channel" id="channelField" value="email">

        <x-field name="identifier" type="email" :label="__('auth.email')" required id="identifierField" autofocus />
        @error('identifier')<p class="error-text">{{ $message }}</p>@enderror

        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('common.sending') }}">
            {{ __('auth.send_code') }}
        </button>
    </form>

    <p class="muted" style="text-align:center;margin:0">
        <a href="{{ route('login') }}" class="link">{{ __('auth.back_to_password') }}</a>
    </p>
</div>

@push('scripts')
<script>
    const field = document.getElementById('identifierField');
    const hidden = document.getElementById('channelField');
    document.querySelectorAll('.channel-btn').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.channel-btn').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
            const channel = button.dataset.channel;
            hidden.value = channel;
            field.type = channel === 'sms' ? 'tel' : 'email';
            document.querySelector('label[for=identifierField]').firstChild.textContent = channel === 'sms' ? @json(__('auth.phone')) : @json(__('auth.email'));
            field.focus();
        });
    });
</script>
@endpush
@endsection
