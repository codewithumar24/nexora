@extends('layouts.app')
@section('title', __('nav.profile'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('account.profile_headline') }}</h1>
        <p class="muted t-small">{{ __('account.profile_subheadline') }}</p>
    </div>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <div class="stack">
        <form method="POST" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" class="panel" data-pending>
            @csrf @method('PUT')

            <div class="panel-head"><h2 class="t-4">{{ __('account.details') }}</h2></div>

            <div class="panel-body stack">
                <div class="row">
                    <img id="avatarPreview" src="{{ $user->avatar_url }}" alt="" class="avatar avatar-lg">
                    <div class="stack-s" style="flex:1">
                        <label class="label" for="avatar">{{ __('account.photo') }}</label>
                        <input id="avatar" type="file" name="avatar" accept="image/*" class="input" data-preview="avatarPreview">
                        <p class="hint">{{ __('account.photo_hint', ['size' => config('nexora.uploads.avatar_max_kb') / 1024]) }}</p>
                    </div>
                </div>

                <div class="grid grid-2" style="gap:16px">
                    <x-field name="first_name" :label="__('auth.first_name')" :value="$user->first_name" required />
                    <x-field name="last_name" :label="__('auth.last_name')" :value="$user->last_name" />
                </div>

                <x-field name="email" type="email" :label="__('auth.email')" :value="$user->email" required
                         :hint="$user->hasVerifiedEmail() ? __('account.email_verified') : __('account.email_unverified')" />

                <div class="grid grid-2" style="gap:16px">
                    <x-field name="job_title" :label="__('auth.job_title')" :value="$user->job_title" />
                    <x-field name="company" :label="__('auth.company')" :value="$user->company" />
                </div>

                <div class="grid grid-2" style="gap:16px">
                    <x-field name="city" :label="__('account.city')" :value="$user->city" />
                    <x-field name="country_code" :label="__('auth.country')" :value="$user->country_code"
                             :options="$countries->pluck('name', 'code')->all()" :placeholder="__('auth.select')" />
                </div>

                <div class="grid grid-3" style="gap:16px">
                    <x-field name="timezone" :label="__('account.timezone')" :value="$user->timezone"
                             :options="collect($timezones)->mapWithKeys(fn ($tz) => [$tz => $tz])->all()" required />

                    <x-field name="locale" :label="__('common.language')" :value="$user->locale"
                             :options="collect(config('nexora.locales'))->map(fn ($l) => $l['native'])->all()" required />

                    <x-field name="currency" :label="__('common.currency')" :value="$user->currency"
                             :options="collect(config('nexora.currencies'))->map(fn ($c, $code) => $code.' '.$c['symbol'])->all()" required />
                </div>

                <x-field name="bio" type="textarea" :label="__('account.bio')" :value="$user->bio" rows="4" maxlength="600" />
            </div>

            <div class="panel-foot" style="display:flex;justify-content:flex-end">
                <button type="submit" class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('common.save_changes') }}</button>
            </div>
        </form>

        <form method="POST" action="{{ route('account.profile.password') }}" class="panel" data-pending>
            @csrf @method('PUT')
            <div class="panel-head"><h2 class="t-4">{{ __('account.change_password') }}</h2></div>
            <div class="panel-body stack">
                <x-field name="current_password" type="password" :label="__('auth.current_password')" required autocomplete="current-password" />
                <div class="grid grid-2" style="gap:16px">
                    <x-field name="password" type="password" :label="__('auth.new_password')" required autocomplete="new-password" :hint="__('auth.password_hint')" />
                    <x-field name="password_confirmation" type="password" :label="__('auth.confirm_password')" required autocomplete="new-password" />
                </div>
            </div>
            <div class="panel-foot" style="display:flex;justify-content:flex-end">
                <button type="submit" class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('auth.update_password') }}</button>
            </div>
        </form>
    </div>

    <aside class="stack">
        <form method="POST" action="{{ route('account.profile.notifications') }}" class="panel">
            @csrf @method('PUT')
            <div class="panel-head"><h2 class="t-4">{{ __('account.notifications_title') }}</h2></div>

            <div class="panel-body stack-s">
                @php $prefs = $user->notification_preferences ?? []; @endphp
                @foreach (['weekly_digest', 'metric_alerts', 'billing_receipts', 'security_alerts', 'product_updates', 'marketing'] as $key)
                    <label class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule);cursor:pointer">
                        <span>
                            <span class="t-small" style="font-weight:600">{{ __('account.pref_'.$key) }}</span><br>
                            <span class="t-micro faint">{{ __('account.pref_'.$key.'_hint') }}</span>
                        </span>
                        <input type="checkbox" name="preferences[{{ $key }}]" value="1" @checked($prefs[$key] ?? false)
                               style="accent-color:var(--brand);width:17px;height:17px">
                    </label>
                @endforeach
            </div>

            <div class="panel-foot" style="display:flex;justify-content:flex-end">
                <button type="submit" class="btn btn-primary btn-sm">{{ __('common.save_changes') }}</button>
            </div>
        </form>

        {{-- Deleting an account is permanent, so it asks twice --}}
        <div class="panel" style="border-color:var(--signal)">
            <div class="panel-head"><h2 class="t-4" style="color:var(--signal)">{{ __('account.delete_title') }}</h2></div>
            <form method="POST" action="{{ route('account.profile.destroy') }}" class="panel-body stack-s">
                @csrf @method('DELETE')
                <p class="t-small muted">{{ __('account.delete_body') }}</p>
                <x-field name="current_password" type="password" :label="__('auth.current_password')" required id="deletePassword" />
                <x-field name="confirmation" :label="__('account.delete_confirm_label')" required id="deleteConfirm"
                         :placeholder="'DELETE'" :hint="__('account.delete_confirm_hint')" />
                <button type="submit" class="btn btn-danger btn-block"
                        data-confirm="{{ __('account.delete_confirm_prompt') }}">{{ __('account.delete_button') }}</button>
            </form>
        </div>
    </aside>
</div>
@endsection
