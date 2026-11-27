@extends('layouts.app')
@section('title', __('nav.roles'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.roles_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.roles_subheadline') }}</p>
    </div>
    <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">{{ __('admin.new_role') }}</a>
@endsection

@section('content')
<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('admin.role') }}</th>
                    <th>{{ __('admin.authority') }}</th>
                    <th class="num-cell">{{ __('admin.permissions_count') }}</th>
                    <th class="num-cell">{{ __('admin.people_count') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($roles as $role)
                    <tr>
                        <td>
                            <div class="row-tight">
                                <span class="dot" style="color:{{ $role->color }}"></span>
                                <div>
                                    <div class="t-small" style="font-weight:600">{{ $role->name }}</div>
                                    <div class="t-micro faint">{{ $role->description }}</div>
                                </div>
                                @if ($role->is_system)<span class="badge">{{ __('admin.system_role') }}</span>@endif
                                @if ($role->is_default)<span class="badge badge-brand">{{ __('admin.default_role') }}</span>@endif
                            </div>
                        </td>
                        <td>
                            <div class="row-tight">
                                <div class="meter" style="width:80px"><i style="width:{{ $role->level }}%"></i></div>
                                <span class="t-micro num">{{ $role->level }}</span>
                            </div>
                        </td>
                        <td class="num-cell t-small">{{ $role->slug === 'super-admin' ? __('pricing.unlimited') : $role->permissions_count }}</td>
                        <td class="num-cell t-small">{{ $role->users_count }}</td>
                        <td class="num-cell">
                            <div class="row-tight" style="justify-content:flex-end">
                                <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-quiet btn-sm">{{ __('common.edit') }}</a>
                                @unless ($role->is_system)
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.role_delete_confirm') }}">{{ __('common.delete') }}</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
