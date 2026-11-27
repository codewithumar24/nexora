@extends('layouts.app')
@section('title', $role->name)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.roles.index') }}">{{ __('nav.roles') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ $role->name }}</h1>
        <p class="muted t-small">{{ trans_choice('admin.role_holders', $users->count(), ['count' => $users->count()]) }}</p>
    </div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.roles.update', $role) }}" data-pending>
    @csrf @method('PUT')
    @include('admin.roles.form')
    <div class="row" style="justify-content:flex-end;margin-top:24px">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-quiet">{{ __('common.cancel') }}</a>
        <button class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('common.save_changes') }}</button>
    </div>
</form>

@if ($users->isNotEmpty())
<section class="panel" style="margin-top:24px">
    <header class="panel-head"><h2 class="t-4">{{ __('admin.people_with_role') }}</h2></header>
    <div class="panel-body row">
        @foreach ($users as $holder)
            <a href="{{ route('admin.users.show', $holder) }}" class="row-tight panel panel-pad" style="padding:8px 12px">
                <span class="avatar avatar-sm avatar-initials">{{ $holder->initials }}</span>
                <span class="t-small">{{ $holder->name }}</span>
            </a>
        @endforeach
    </div>
</section>
@endif
@endsection
