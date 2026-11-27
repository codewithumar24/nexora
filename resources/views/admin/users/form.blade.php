{{-- Shared by create and edit --}}
@php $editing = isset($user); @endphp

<div class="grid grid-sidebar" style="align-items:start">
    <div class="panel">
        <div class="panel-head"><h2 class="t-4">{{ __('admin.account_details') }}</h2></div>

        <div class="panel-body stack">
            <div class="grid grid-2" style="gap:16px">
                <x-field name="first_name" :label="__('auth.first_name')" :value="$editing ? $user->first_name : null" required />
                <x-field name="last_name" :label="__('auth.last_name')" :value="$editing ? $user->last_name : null" />
            </div>

            <div class="grid grid-2" style="gap:16px">
                <x-field name="email" type="email" :label="__('auth.email')" :value="$editing ? $user->email : null" required />
                <x-field name="phone" type="tel" :label="__('auth.phone')" :value="$editing ? $user->phone : null" />
            </div>

            <div class="grid grid-2" style="gap:16px">
                <x-field name="company" :label="__('auth.company')" :value="$editing ? $user->company : null" />
                <x-field name="job_title" :label="__('auth.job_title')" :value="$editing ? $user->job_title : null" />
            </div>

            <div class="grid grid-3" style="gap:16px">
                <x-field name="country_code" :label="__('auth.country')" :value="$editing ? $user->country_code : null"
                         :options="$countries->pluck('name', 'code')->all()" :placeholder="__('auth.select')" />
                <x-field name="timezone" :label="__('account.timezone')" :value="$editing ? $user->timezone : 'UTC'"
                         :options="collect(\DateTimeZone::listIdentifiers())->mapWithKeys(fn ($tz) => [$tz => $tz])->all()" />
                <x-field name="locale" :label="__('common.language')" :value="$editing ? $user->locale : app()->getLocale()"
                         :options="collect(config('nexora.locales'))->map(fn ($l) => $l['native'])->all()" />
            </div>

            <x-field name="password" type="password"
                     :label="$editing ? __('admin.new_password_optional') : __('admin.password_optional')"
                     :hint="$editing ? __('admin.password_edit_hint') : __('admin.password_create_hint')"
                     autocomplete="new-password" />

            @if ($editing)
                <x-field name="password_confirmation" type="password" :label="__('auth.confirm_password')" autocomplete="new-password" />
                <x-field name="bio" type="textarea" :label="__('account.bio')" :value="$user->bio" rows="3" />
            @endif
        </div>
    </div>

    <aside class="stack">
        <div class="panel">
            <div class="panel-head"><h2 class="t-4">{{ __('admin.access') }}</h2></div>
            <div class="panel-body stack">
                <div class="field">
                    <span class="label">{{ __('admin.roles') }} <span style="color:var(--signal)">*</span></span>
                    <p class="hint" style="margin-bottom:8px">{{ __('admin.roles_hint') }}</p>
                    @foreach ($roles as $role)
                        <label class="check" style="padding:9px 11px;border:1px solid var(--rule);border-radius:var(--radius);margin-bottom:6px">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}"
                                   @checked($editing ? $user->roles->contains($role->id) : $role->is_default)
                                   @disabled($role->slug === 'super-admin' && ! auth()->user()->isSuperAdmin())>
                            <span>
                                <span class="t-small" style="font-weight:600;color:{{ $role->color }}">{{ $role->name }}</span><br>
                                <span class="t-micro faint">{{ $role->description }}</span>
                            </span>
                        </label>
                    @endforeach
                    @error('roles')<p class="error-text">{{ $message }}</p>@enderror
                </div>

                <x-field name="status" :label="__('common.status')" required :value="$editing ? $user->status : 'active'"
                         :options="[
                            'pending' => __('status.pending'),
                            'active' => __('status.active'),
                            'suspended' => __('status.suspended'),
                            'banned' => __('status.banned'),
                            'archived' => __('status.archived'),
                         ]" />

                @if ($editing)
                    <x-field name="suspension_reason" :label="__('admin.suspension_reason')" :value="$user->suspension_reason"
                             :hint="__('admin.suspension_reason_hint')" />
                @endif

                <label class="check">
                    <input type="checkbox" name="must_change_password" value="1" @checked($editing && $user->must_change_password)>
                    <span>{{ __('admin.force_password_change') }}</span>
                </label>

                @if (! $editing)
                    <label class="check">
                        <input type="checkbox" name="send_invite" value="1" checked>
                        <span>{{ __('admin.email_credentials') }}</span>
                    </label>
                @endif
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h2 class="t-4">{{ __('account.photo') }}</h2></div>
            <div class="panel-body row">
                <img id="adminAvatarPreview" src="{{ $editing ? $user->avatar_url : asset('assets/img/avatars/placeholder.svg') }}"
                     alt="" class="avatar avatar-lg">
                <input type="file" name="avatar" accept="image/*" class="input" data-preview="adminAvatarPreview" style="flex:1">
            </div>
        </div>
    </aside>
</div>
