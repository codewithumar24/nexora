@extends('layouts.app')
@section('title', __('nav.team_and_settings'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('workspace.headline') }}</h1>
        <p class="muted t-small">{{ __('workspace.subheadline') }}</p>
    </div>
    <button class="btn btn-primary" data-modal-open="inviteModal">{{ __('workspace.invite') }}</button>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <form method="POST" action="{{ route('account.workspace.update') }}" enctype="multipart/form-data" class="panel" data-pending>
        @csrf @method('PUT')
        <div class="panel-head"><h2 class="t-4">{{ __('workspace.details') }}</h2></div>

        <div class="panel-body stack">
            <div class="row">
                <img id="logoPreview" src="{{ $organization->logo_url }}" alt="" class="avatar avatar-lg" style="border-radius:6px">
                <div class="stack-s" style="flex:1">
                    <label class="label" for="logo">{{ __('workspace.logo') }}</label>
                    <input id="logo" type="file" name="logo" accept="image/*" class="input" data-preview="logoPreview">
                </div>
            </div>

            <x-field name="name" :label="__('workspace.name')" :value="$organization->name" required />

            <div class="grid grid-2" style="gap:16px">
                <x-field name="website" type="url" :label="__('workspace.website')" :value="$organization->website" />
                <x-field name="industry" :label="__('workspace.industry')" :value="$organization->industry" />
            </div>

            <div class="grid grid-3" style="gap:16px">
                <x-field name="company_size" :label="__('auth.company_size')" :value="$organization->company_size"
                         :options="['1-10' => '1–10', '11-50' => '11–50', '51-200' => '51–200', '201-1000' => '201–1,000', '1000+' => '1,000+']"
                         :placeholder="__('auth.select')" />
                <x-field name="country_code" :label="__('auth.country')" :value="$organization->country_code"
                         :options="$countries->pluck('name', 'code')->all()" :placeholder="__('auth.select')" />
                <x-field name="currency" :label="__('common.currency')" :value="$organization->currency" required
                         :options="collect(config('nexora.currencies'))->map(fn ($c, $code) => $code)->all()" />
            </div>

            <x-field name="timezone" :label="__('account.timezone')" :value="$organization->timezone" required
                     :options="collect(\DateTimeZone::listIdentifiers())->mapWithKeys(fn ($tz) => [$tz => $tz])->all()" />

            <hr class="rule">
            <h3 class="t-4">{{ __('workspace.billing_details') }}</h3>

            <div class="grid grid-2" style="gap:16px">
                <x-field name="billing_email" type="email" :label="__('workspace.billing_email')" :value="$organization->billing_email" />
                <x-field name="vat_number" :label="__('workspace.vat_number')" :value="$organization->vat_number"
                         :hint="__('workspace.vat_hint')" />
            </div>

            <x-field name="billing_address" type="textarea" :label="__('workspace.billing_address')"
                     :value="$organization->billing_address" rows="3" />
        </div>

        <div class="panel-foot" style="display:flex;justify-content:flex-end">
            <button type="submit" class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('common.save_changes') }}</button>
        </div>
    </form>

    <aside class="stack">
        <section class="panel">
            <header class="panel-head">
                <h2 class="t-4">{{ __('workspace.members') }}</h2>
                <span class="badge">{{ $members->count() }}</span>
            </header>
            <div class="panel-body stack-s">
                @foreach ($members as $member)
                    <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                        <div class="row-tight">
                            @if ($member->avatar_path)
                                <img src="{{ $member->avatar_url }}" alt="" class="avatar avatar-sm">
                            @else
                                <span class="avatar avatar-sm avatar-initials">{{ $member->initials }}</span>
                            @endif
                            <div style="min-width:0">
                                <div class="t-small" style="font-weight:600">{{ $member->name }}</div>
                                <div class="t-micro faint">{{ $member->email }}</div>
                            </div>
                        </div>

                        <div class="row-tight">
                            @if ($member->id === $organization->owner_id)
                                <span class="badge badge-brand">{{ __('workspace.owner') }}</span>
                            @else
                                <span class="badge">{{ $member->primaryRole()?->name }}</span>
                                @if (auth()->id() === $organization->owner_id)
                                    <form method="POST" action="{{ route('account.workspace.member.remove', $member->id) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-quiet btn-sm" data-confirm="{{ __('workspace.remove_confirm') }}">&times;</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        @if ($invitations->isNotEmpty())
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ __('workspace.pending_invites') }}</h2></header>
            <div class="panel-body stack-s">
                @foreach ($invitations as $invitation)
                    <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                        <div>
                            <div class="t-small">{{ $invitation->email }}</div>
                            <div class="t-micro faint">{{ __('workspace.invited_by', ['name' => $invitation->inviter?->name]) }} · {{ $invitation->created_at->diffForHumans() }}</div>
                        </div>
                        <form method="POST" action="{{ route('account.workspace.invite.revoke', $invitation) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-quiet btn-sm">{{ __('workspace.revoke') }}</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
        @endif
    </aside>
</div>

<div class="overlay" id="inviteModal" role="dialog" aria-modal="true" aria-labelledby="inviteTitle">
    <form method="POST" action="{{ route('account.workspace.invite') }}" class="modal" data-pending>
        @csrf
        <div class="modal-head"><h2 class="t-3" id="inviteTitle">{{ __('workspace.invite_title') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="email" type="email" :label="__('auth.email')" required id="inviteEmail" />
            <x-field name="role_id" :label="__('workspace.role')" required id="inviteRole"
                     :options="$roles->pluck('name', 'id')->all()" :hint="__('workspace.role_hint')" />
            <x-field name="message" type="textarea" :label="__('workspace.invite_message')" rows="3" id="inviteMessage"
                     :placeholder="__('workspace.invite_message_placeholder')" />
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary" data-pending="{{ __('common.sending') }}">{{ __('workspace.send_invite') }}</button>
        </div>
    </form>
</div>
@endsection
