@extends('layouts.auth')
@section('title', __('auth.register_title') . ' — ' . config('nexora.brand.name'))

@section('form')
<div class="stack" style="gap:24px" data-stepper>
    @include('partials.auth-head', [
        'icon'  => 'spark',
        'tone'  => 'dawn',
        'title' => __('auth.register_headline'),
        'body'  => __('auth.register_subheadline', ['days' => config('nexora.billing.trial_days')]),
    ])

    <ul class="row" style="list-style:none;padding:0;margin:-6px 0 0;gap:8px">
        @foreach ((array) __('auth.trial_points') as $point)
            <li class="badge badge-positive">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                {{ str_replace(':days', config('nexora.billing.trial_days'), $point) }}
            </li>
        @endforeach
    </ul>

    {{-- Two steps: who you are, then how you work --}}
    <div class="steps-bar" role="list" aria-label="{{ __('auth.signup_progress') }}">
        @foreach ([__('auth.step_account'), __('auth.step_workspace')] as $index => $stepLabel)
            <div data-step-pip role="listitem">{{ $index + 1 }}. {{ $stepLabel }}</div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="stack" data-pending>
        @csrf
        <input type="hidden" name="plan" value="{{ old('plan', $selected) }}">
        <input type="hidden" name="interval" value="{{ old('interval', 'monthly') }}">
        <input type="hidden" name="timezone" id="tzField" value="{{ old('timezone', 'UTC') }}">

        {{-- Step 1 --}}
        <div data-step class="stack">
            <div class="grid grid-2" style="gap:14px">
                <x-field name="first_name" icon="user" :label="__('auth.first_name')" required autocomplete="given-name" autofocus />
                <x-field name="last_name" :label="__('auth.last_name')" autocomplete="family-name" />
            </div>

            <x-field name="email" type="email" icon="mail" :label="__('auth.work_email')" required autocomplete="username" placeholder="you@company.com" />

            <x-field name="password" type="password" icon="lock" :label="__('auth.password')" required strength
                     autocomplete="new-password" :hint="__('auth.password_hint')" />

            <x-field name="password_confirmation" type="password" icon="lock" :label="__('auth.confirm_password')" required
                     autocomplete="new-password" data-mismatch="{{ __('auth.password_mismatch') }}" />

            <button type="button" class="btn btn-primary btn-lg btn-block" data-step-next>
                {{ __('common.continue') }}
                <svg class="arrow" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>

        {{-- Step 2 --}}
        <div data-step class="stack" hidden>
            <x-field name="company" icon="building" :label="__('auth.company')" required autocomplete="organization" />
            <x-field name="job_title" icon="briefcase" :label="__('auth.job_title')" autocomplete="organization-title" />

            <div class="grid grid-2" style="gap:14px">
                <x-field
                    name="company_size"
                    :label="__('auth.company_size')"
                    :options="['1-10' => '1–10', '11-50' => '11–50', '51-200' => '51–200', '201-1000' => '201–1,000', '1000+' => '1,000+']"
                    :placeholder="__('auth.select')" />

                <x-field
                    name="country_code"
                    :label="__('auth.country')"
                    :options="$countries->pluck('name', 'code')->all()"
                    :placeholder="__('auth.select')" />
            </div>

            <x-field name="phone" type="tel" icon="phone" :label="__('auth.phone_optional')" :hint="__('auth.phone_hint')" autocomplete="tel" />

            <label class="check">
                <input type="checkbox" name="marketing_opt_in" value="1" @checked(old('marketing_opt_in'))>
                <span>{{ __('auth.marketing_opt_in') }}</span>
            </label>

            <label class="check">
                <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                <span>{!! __('auth.accept_terms', [
                    'terms' => '<a href="'.route('page', 'terms').'" class="link">'.e(__('common.terms')).'</a>',
                    'privacy' => '<a href="'.route('page', 'privacy').'" class="link">'.e(__('common.privacy')).'</a>',
                ]) !!}</span>
            </label>
            @error('terms')<p class="error-text">{{ $message }}</p>@enderror

            <div class="row-tight">
                <button type="button" class="btn btn-outline btn-lg" data-step-back>{{ __('common.back') }}</button>
                <button type="submit" class="btn btn-primary btn-lg" style="flex:1" data-pending="{{ __('auth.creating_account') }}">
                    {{ __('auth.create_account') }}
                </button>
            </div>
        </div>
    </form>

    @if (config('nexora.auth.methods.social'))
        <div class="auth-divider">{{ __('auth.signup_other_ways') }}</div>
        @include('partials.social-buttons')
    @endif

    <p class="muted" style="text-align:center;margin:0">
        {{ __('auth.have_account') }}
        <a href="{{ route('login') }}" class="link">{{ __('auth.sign_in') }}</a>
    </p>
</div>

@push('scripts')
<script>
    // Set the timezone from the browser so every timestamp reads locally from day one.
    document.getElementById('tzField').value = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
</script>
@endpush
@endsection
