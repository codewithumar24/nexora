@extends('layouts.app')
@section('title', __('nav.users'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.users_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.users_subheadline', ['count' => number_format($counts['all'])]) }}</p>
    </div>

    <div class="row-tight">
        @permission('users.export')
            <a href="{{ route('admin.users.export', request()->query()) }}" class="btn btn-outline">{{ __('common.export') }}</a>
        @endpermission
        @permission('users.create')
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">{{ __('admin.new_user') }}</a>
        @endpermission
    </div>
@endsection

@section('content')

<div class="grid grid-4" style="margin-bottom:20px">
    @foreach (['all' => null, 'active' => 'active', 'pending' => 'pending', 'suspended' => 'suspended'] as $key => $statusValue)
        <a href="{{ route('admin.users.index', array_filter(['status' => $statusValue])) }}" class="panel kpi">
            <div class="kpi-label">{{ __('admin.count_'.$key) }}</div>
            <div class="kpi-value num">{{ number_format($counts[$key]) }}</div>
        </a>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.users.bulk') }}">
    @csrf

    {{-- Filters --}}
    <div class="panel panel-pad" style="margin-bottom:16px">
        <form method="GET" class="row" style="gap:12px">
            <input class="input" type="search" name="q" value="{{ request('q') }}"
                   placeholder="{{ __('admin.search_users') }}" style="flex:1;min-width:200px" data-search-submit>

            <select class="select" name="status" style="width:auto" data-auto-submit>
                <option value="">{{ __('admin.all_statuses') }}</option>
                @foreach (['active', 'pending', 'suspended', 'banned', 'archived'] as $option)
                    <option value="{{ $option }}" @selected(request('status') === $option)>{{ __('status.'.$option) }}</option>
                @endforeach
            </select>

            <select class="select" name="role" style="width:auto" data-auto-submit>
                <option value="">{{ __('admin.all_roles') }}</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>
                @endforeach
            </select>

            <select class="select" name="country" style="width:auto" data-auto-submit>
                <option value="">{{ __('admin.all_countries') }}</option>
                @foreach ($countries as $country)
                    <option value="{{ $country->code }}" @selected(request('country') === $country->code)>{{ $country->name }}</option>
                @endforeach
            </select>

            @if (request()->hasAny(['q', 'status', 'role', 'country']))
                <a href="{{ route('admin.users.index') }}" class="btn btn-quiet">{{ __('common.clear') }}</a>
            @endif
        </form>
    </div>

    {{-- Bulk action bar appears once rows are selected --}}
    <div class="panel panel-pad spread" data-bulk-bar hidden style="margin-bottom:16px;border-color:var(--brand)">
        <span class="t-small"><b data-bulk-count>0</b> {{ __('admin.selected') }}</span>
        <div class="row-tight">
            <select class="select" name="action" style="width:auto">
                <option value="activate">{{ __('admin.bulk_activate') }}</option>
                <option value="verify">{{ __('admin.bulk_verify') }}</option>
                <option value="suspend">{{ __('admin.bulk_suspend') }}</option>
                <option value="export">{{ __('admin.bulk_export') }}</option>
                <option value="delete">{{ __('admin.bulk_delete') }}</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm" data-confirm="{{ __('admin.bulk_confirm') }}">{{ __('common.apply') }}</button>
        </div>
    </div>

    <section class="panel">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:36px"><input type="checkbox" data-select-all aria-label="{{ __('admin.select_all') }}"></th>
                        <th>{{ __('admin.person') }}</th>
                        <th>{{ __('admin.roles') }}</th>
                        <th>{{ __('admin.company') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th>{{ __('admin.last_seen') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $person)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $person->id }}" aria-label="{{ $person->name }}"></td>
                            <td>
                                <a href="{{ route('admin.users.show', $person) }}" class="row-tight">
                                    @if ($person->avatar_path)
                                        <img src="{{ $person->avatar_url }}" alt="" class="avatar avatar-sm">
                                    @else
                                        <span class="avatar avatar-sm avatar-initials">{{ $person->initials }}</span>
                                    @endif
                                    <div style="min-width:0">
                                        <div class="t-small" style="font-weight:600">{{ $person->name }}</div>
                                        <div class="t-micro faint">{{ $person->email }}</div>
                                    </div>
                                </a>
                            </td>
                            <td>
                                @foreach ($person->roles as $role)
                                    <span class="badge" style="color:{{ $role->color }}">{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td class="t-micro">{{ $person->company ?: '—' }}</td>
                            <td><x-status :status="$person->status" /></td>
                            <td class="t-micro">{{ $person->last_login_at?->diffForHumans() ?? __('admin.never') }}</td>
                            <td class="num-cell">
                                <div class="row-tight" style="justify-content:flex-end">
                                    @permission('users.update')
                                        <a href="{{ route('admin.users.edit', $person) }}" class="btn btn-quiet btn-sm">{{ __('common.edit') }}</a>
                                    @endpermission
                                    @permission('users.impersonate')
                                        @if (! $person->isAdmin())
                                            <button type="submit" formaction="{{ route('admin.users.impersonate', $person) }}" formmethod="POST"
                                                    class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.impersonate_confirm', ['name' => $person->name]) }}">
                                                {{ __('admin.impersonate') }}
                                            </button>
                                        @endif
                                    @endpermission
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty :title="__('admin.no_users_title')" :body="__('admin.no_users_body')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())<div class="panel-foot">{{ $users->links('partials.pagination') }}</div>@endif
    </section>
</form>
@endsection
