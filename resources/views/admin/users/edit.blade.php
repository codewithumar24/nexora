@extends('layouts.app')
@section('title', __('common.edit') . ' — ' . $user->name)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs">
            <a href="{{ route('admin.users.index') }}">{{ __('nav.users') }}</a><span aria-hidden="true">/</span>
            <a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a><span aria-hidden="true">/</span>
        </nav>
        <h1 class="t-2">{{ __('admin.edit_user', ['name' => $user->name]) }}</h1>
    </div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data" data-pending>
    @csrf @method('PUT')
    @include('admin.users.form')

    <div class="row" style="justify-content:flex-end;margin-top:24px">
        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-quiet">{{ __('common.cancel') }}</a>
        <button type="submit" class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('common.save_changes') }}</button>
    </div>
</form>

{{-- Direct permission overrides sit apart: they beat the roles above --}}
@permission('roles.manage')
<form method="POST" action="{{ route('admin.users.permissions', $user) }}" class="panel" style="margin-top:24px">
    @csrf @method('PUT')
    <div class="panel-head">
        <div>
            <h2 class="t-4">{{ __('admin.direct_permissions') }}</h2>
            <p class="t-micro muted" style="margin:2px 0 0">{{ __('admin.direct_permissions_hint') }}</p>
        </div>
    </div>

    <div class="panel-body stack">
        @php
            $granted = $user->directPermissions->where('pivot.granted', true)->pluck('slug')->all();
            $denied  = $user->directPermissions->where('pivot.granted', false)->pluck('slug')->all();
        @endphp

        @foreach ($permissions as $group => $items)
            <div class="stack-s">
                <h3 class="t-4">{{ $group }}</h3>
                <div class="grid grid-2" style="gap:8px">
                    @foreach ($items as $permission)
                        <div class="spread" style="padding:8px 11px;border:1px solid var(--rule);border-radius:var(--radius)">
                            <div style="min-width:0">
                                <div class="t-small">{{ $permission->name }}</div>
                                <code class="t-micro faint">{{ $permission->slug }}</code>
                            </div>
                            <div class="row-tight">
                                <label class="check" title="{{ __('admin.grant') }}">
                                    <input type="checkbox" name="granted[]" value="{{ $permission->slug }}" @checked(in_array($permission->slug, $granted, true))>
                                    <span class="t-micro" style="color:var(--positive)">{{ __('admin.grant') }}</span>
                                </label>
                                <label class="check" title="{{ __('admin.deny') }}">
                                    <input type="checkbox" name="denied[]" value="{{ $permission->slug }}" @checked(in_array($permission->slug, $denied, true))>
                                    <span class="t-micro" style="color:var(--signal)">{{ __('admin.deny') }}</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="panel-foot" style="display:flex;justify-content:flex-end">
        <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.save_permissions') }}</button>
    </div>
</form>
@endpermission
@endsection
