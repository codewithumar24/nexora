@extends('layouts.app')
@section('title', $post->title)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.content.posts.index') }}">{{ __('nav.articles') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ $post->title }}</h1>
    </div>
    <a href="{{ route('blog.show', $post) }}" class="btn btn-outline" target="_blank" rel="noopener">{{ __('admin.preview') }}</a>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.content.posts.update', $post) }}" enctype="multipart/form-data" data-pending>
    @csrf @method('PUT')
    @include('admin.content.posts.form')
    <div class="row" style="justify-content:flex-end;margin-top:24px">
        <a href="{{ route('admin.content.posts.index') }}" class="btn btn-quiet">{{ __('common.cancel') }}</a>
        <button class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('common.save_changes') }}</button>
    </div>
</form>
@endsection
