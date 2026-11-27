@extends('layouts.auth')
@section('title', __('auth.reset_request_title'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', ['icon' => 'reset', 'title' => __('auth.reset_request_headline'), 'body' => __('auth.reset_request_body')])

    <form method="POST" action="{{ route('password.email') }}" class="stack" data-pending>
        @csrf
        <x-field name="email" type="email" icon="mail" :label="__('auth.email')" required autocomplete="username" autofocus />
        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('common.sending') }}">
            {{ __('auth.send_reset_link') }}
        </button>
    </form>

    <p class="muted" style="text-align:center;margin:0">
        <a href="{{ route('login') }}" class="link">{{ __('auth.back_to_sign_in') }}</a>
    </p>
</div>
@endsection
