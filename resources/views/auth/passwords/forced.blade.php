@extends('layouts.auth')
@section('title', __('auth.forced_title'))

@section('form')
<div class="stack" style="gap:24px">
    @include('partials.auth-head', ['icon' => 'lock', 'tone' => 'dawn', 'title' => __('auth.forced_headline'), 'body' => __('auth.forced_body')])

    <form method="POST" action="{{ route('password.forced.update') }}" class="stack" data-pending>
        @csrf
        <x-field name="current_password" type="password" icon="lock" :label="__('auth.current_password')" required autocomplete="current-password" autofocus />
        <x-field name="password" type="password" icon="lock" strength :label="__('auth.new_password')" required autocomplete="new-password" :hint="__('auth.password_hint')" />
        <x-field name="password_confirmation" type="password" icon="lock" :label="__('auth.confirm_password')" required autocomplete="new-password" />

        <button type="submit" class="btn btn-primary btn-lg btn-block" data-pending="{{ __('common.saving') }}">
            {{ __('auth.update_password') }}
        </button>
    </form>
</div>
@endsection
