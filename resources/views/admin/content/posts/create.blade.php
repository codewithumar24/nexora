@extends('layouts.app')
@section('title', __('admin.new_post'))

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.content.posts.index') }}">{{ __('nav.articles') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ __('admin.new_post') }}</h1>
    </div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.content.posts.store') }}" enctype="multipart/form-data" data-pending>
    @csrf
    @include('admin.content.posts.form')
    <div class="row" style="justify-content:flex-end;margin-top:24px">
        <a href="{{ route('admin.content.posts.index') }}" class="btn btn-quiet">{{ __('common.cancel') }}</a>
        <button class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('admin.save_post') }}</button>
    </div>
</form>
@endsection
