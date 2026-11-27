@extends('layouts.auth')
@section('title', __('auth.magic_title'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', ['icon' => 'mail', 'title' => __('auth.magic_headline'), 'body' => __('auth.magic_subheadline', ['minutes' => config('nexora.auth.magic_link_ttl_minutes')])])

    <form method="POST" action="{{ route('login.magic.send') }}" class="stack" data-pending>
        @csrf
        <x-field name="email" type="email" icon="mail" :label="__('auth.email')" required autocomplete="username" autofocus />
        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('common.sending') }}">
            {{ __('auth.send_link') }}
        </button>
    </form>

    <p class="muted" style="text-align:center;margin:0">
        <a href="{{ route('login') }}" class="link">{{ __('auth.back_to_password') }}</a>
    </p>
</div>
@endsection
