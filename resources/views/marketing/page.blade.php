@extends('layouts.marketing')
@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description)

@section('content')
<x-marketing.page-header :title="$page->title" />

<section class="section">
    <div class="shell">
        <div class="prose">{!! $page->body !!}</div>
        <p class="t-micro faint" style="margin-top:40px">{{ __('common.last_updated', ['date' => $page->updated_at->translatedFormat('j F Y')]) }}</p>
    </div>
</section>
@endsection
