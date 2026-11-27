@extends('layouts.app')
@section('title', __('nav.permissions'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.permissions_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.permissions_subheadline') }}</p>
    </div>
    <button class="btn btn-primary" data-modal-open="permissionModal">{{ __('admin.new_permission') }}</button>
@endsection

@section('content')
<div class="stack">
    @foreach ($groups as $group => $items)
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ $group }}</h2><span class="badge">{{ $items->count() }}</span></header>
            <div class="table-wrap">
                <table class="table table-compact">
                    <tbody>
                        @foreach ($items as $permission)
                            <tr>
                                <td>
                                    <div class="t-small" style="font-weight:600">{{ $permission->name }}</div>
                                    <div class="t-micro faint">{{ $permission->description }}</div>
                                </td>
                                <td><code class="t-micro">{{ $permission->slug }}</code></td>
                                <td>@if ($permission->is_dangerous)<span class="badge badge-signal">{{ __('admin.destructive') }}</span>@endif</td>
                                <td class="num-cell">
                                    <form method="POST" action="{{ route('admin.permissions.destroy', $permission) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.permission_delete_confirm') }}">{{ __('common.delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>

<div class="overlay" id="permissionModal" role="dialog" aria-modal="true" aria-labelledby="permTitle">
    <form method="POST" action="{{ route('admin.permissions.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="permTitle">{{ __('admin.new_permission') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="name" :label="__('admin.permission_name')" required id="permName" />
            <x-field name="slug" :label="__('admin.permission_slug')" required id="permSlug"
                     :placeholder="'invoices.export'" :hint="__('admin.permission_slug_hint')" />
            <x-field name="group" :label="__('admin.permission_group')" required id="permGroup"
                     :options="$groups->keys()->mapWithKeys(fn ($g) => [$g => $g])->all()" />
            <x-field name="description" :label="__('common.description')" id="permDescription" />
            <label class="check">
                <input type="checkbox" name="is_dangerous" value="1">
                <span>{{ __('admin.mark_destructive') }}</span>
            </label>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
