@extends('layouts.auth')
@section('title', __('auth.reset_title'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', ['icon' => 'lock', 'title' => __('auth.reset_headline'), 'body' => null])

    <form method="POST" action="{{ route('password.update') }}" class="stack" data-pending>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-field name="email" type="email" icon="mail" :label="__('auth.email')" :value="$email" required readonly />
        <x-field name="password" type="password" icon="lock" strength :label="__('auth.new_password')" required
                 autocomplete="new-password" autofocus :hint="__('auth.password_hint')" />
        <x-field name="password_confirmation" type="password" icon="lock" :label="__('auth.confirm_password')" required autocomplete="new-password" />

        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('common.saving') }}">
            {{ __('auth.set_new_password') }}
        </button>
    </form>
</div>
@endsection
