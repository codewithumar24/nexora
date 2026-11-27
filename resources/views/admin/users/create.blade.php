@extends('layouts.app')
@section('title', __('admin.new_user'))

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.users.index') }}">{{ __('nav.users') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ __('admin.new_user') }}</h1>
    </div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data" data-pending>
    @csrf
    @include('admin.users.form')

    <div class="row" style="justify-content:flex-end;margin-top:24px">
        <a href="{{ route('admin.users.index') }}" class="btn btn-quiet">{{ __('common.cancel') }}</a>
        <button type="submit" class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('admin.create_user') }}</button>
    </div>
</form>
@endsection
