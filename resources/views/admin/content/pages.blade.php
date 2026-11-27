@extends('layouts.app')
@section('title', __('nav.pages'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.pages_headline') }}</h1>
    @permission('content.manage')<button class="btn btn-primary" data-modal-open="pageModal">{{ __('admin.new_page') }}</button>@endpermission
@endsection

@section('content')
<div class="stack">
    @forelse ($pages as $page)
        <form method="POST" action="{{ route('admin.content.pages.update', $page) }}" class="panel">
            @csrf @method('PUT')
            <div class="panel-head">
                <h2 class="t-4">{{ $page->title }}</h2>
                <div class="row-tight">
                    <x-status :status="$page->is_published ? 'published' : 'draft'" />
                    <a href="{{ route('page', $page->slug) }}" class="btn btn-quiet btn-sm" target="_blank" rel="noopener">{{ __('common.view') }}</a>
                </div>
            </div>
            <div class="panel-body stack">
                <div class="grid grid-2" style="gap:12px">
                    <x-field name="title" :label="__('admin.page_title')" :value="$page->title" required :id="'pt'.$page->id" />
                    <x-field name="slug" :label="__('admin.page_slug')" :value="$page->slug" required :id="'ps'.$page->id" />
                </div>
                <x-field name="body" type="textarea" :label="__('admin.body')" :value="$page->body" required rows="10" :id="'pb'.$page->id" />
                <div class="grid grid-2" style="gap:12px">
                    <x-field name="meta_title" :label="__('admin.meta_title')" :value="$page->meta_title" :id="'pmt'.$page->id" />
                    <x-field name="meta_description" :label="__('admin.meta_description')" :value="$page->meta_description" :id="'pmd'.$page->id" />
                </div>
                <div class="row-tight">
                    <label class="check"><input type="checkbox" name="is_published" value="1" @checked($page->is_published)><span class="t-small">{{ __('status.published') }}</span></label>
                    <label class="check"><input type="checkbox" name="show_in_footer" value="1" @checked($page->show_in_footer)><span class="t-small">{{ __('admin.show_in_footer') }}</span></label>
                </div>
            </div>
            <div class="panel-foot" style="display:flex;justify-content:flex-end">
                <button class="btn btn-primary btn-sm">{{ __('common.save_changes') }}</button>
            </div>
        </form>
    @empty
        <x-empty :title="__('admin.no_pages')" />
    @endforelse
</div>

<div class="overlay" id="pageModal" role="dialog" aria-modal="true" aria-labelledby="pageTitle">
    <form method="POST" action="{{ route('admin.content.pages.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="pageTitle">{{ __('admin.new_page') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="title" :label="__('admin.page_title')" required id="newPageTitle" />
            <x-field name="slug" :label="__('admin.page_slug')" id="newPageSlug" :hint="__('admin.page_slug_hint')" />
            <x-field name="body" type="textarea" :label="__('admin.body')" required rows="8" id="newPageBody" />
            <div class="row-tight">
                <label class="check"><input type="checkbox" name="is_published" value="1" checked><span>{{ __('status.published') }}</span></label>
                <label class="check"><input type="checkbox" name="show_in_footer" value="1" checked><span>{{ __('admin.show_in_footer') }}</span></label>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
