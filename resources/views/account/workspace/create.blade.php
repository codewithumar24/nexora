@extends('layouts.app')
@section('title', __('workspace.create_title'))

@section('content')
<div style="max-width:560px;margin-inline:auto;padding-top:32px">
    <div class="stack" style="margin-bottom:24px">
        <h1 class="t-2">{{ __('workspace.create_headline') }}</h1>
        <p class="lede">{{ __('workspace.create_body') }}</p>
    </div>

    <form method="POST" action="{{ route('account.workspace.store') }}" class="panel" data-pending>
        @csrf

        <div class="panel-body stack">
            <x-field name="name" :label="__('workspace.name')" required autofocus
                     :placeholder="auth()->user()->company ?: __('workspace.name_placeholder')"
                     :value="auth()->user()->company" />

            <div class="grid grid-2" style="gap:16px">
                <x-field name="industry" :label="__('workspace.industry')" />
                <x-field name="company_size" :label="__('auth.company_size')"
                         :options="['1-10' => '1–10', '11-50' => '11–50', '51-200' => '51–200', '201-1000' => '201–1,000', '1000+' => '1,000+']"
                         :placeholder="__('auth.select')" />
            </div>

            <div class="grid grid-3" style="gap:16px">
                <x-field name="country_code" :label="__('auth.country')" :value="auth()->user()->country_code"
                         :options="$countries->pluck('name', 'code')->all()" :placeholder="__('auth.select')" />

                <x-field name="timezone" :label="__('account.timezone')" required
                         :value="auth()->user()->timezone"
                         :options="collect(\DateTimeZone::listIdentifiers())->mapWithKeys(fn ($tz) => [$tz => $tz])->all()" />

                <x-field name="currency" :label="__('common.currency')" required
                         :value="auth()->user()->currency"
                         :options="collect(config('nexora.currencies'))->map(fn ($c, $code) => $code)->all()" />
            </div>
        </div>

        <div class="panel-foot" style="display:flex;justify-content:flex-end">
            <button type="submit" class="btn btn-primary" data-pending="{{ __('common.saving') }}">
                {{ __('workspace.create_button') }}
            </button>
        </div>
    </form>
</div>
@endsection
