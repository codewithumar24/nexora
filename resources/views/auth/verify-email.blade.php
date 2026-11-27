@extends('layouts.auth')
@section('title', __('auth.verify_title'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', ['icon' => 'mail', 'tone' => 'dawn', 'title' => __('auth.verify_headline'), 'body' => __('auth.verify_body', ['email' => auth()->user()->email])])

    <div class="callout">{{ __('auth.verify_hint') }}</div>

    <form method="POST" action="{{ route('verification.send') }}" data-pending>
        @csrf
        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('common.sending') }}">
            {{ __('auth.resend_verification') }}
        </button>
    </form>

    <div class="row-tight">
        <a href="{{ route('account.dashboard') }}" class="btn btn-outline" style="flex:1">{{ __('auth.continue_anyway') }}</a>
        <form method="POST" action="{{ route('logout') }}" style="flex:1">
            @csrf
            <button type="submit" class="btn btn-quiet btn-block">{{ __('nav.sign_out') }}</button>
        </form>
    </div>
</div>
@endsection
