@extends('layouts.app')
@section('title', __('admin.new_role'))

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.roles.index') }}">{{ __('nav.roles') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ __('admin.new_role') }}</h1>
    </div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.roles.store') }}" data-pending>
    @csrf
    @include('admin.roles.form')
    <div class="row" style="justify-content:flex-end;margin-top:24px">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-quiet">{{ __('common.cancel') }}</a>
        <button class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('admin.create_role') }}</button>
    </div>
</form>
@endsection
