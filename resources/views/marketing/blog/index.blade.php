@extends('layouts.marketing')
@section('title', __('blog.title') . ' — ' . config('nexora.brand.name'))
@section('description', __('blog.description'))

@section('content')
<x-marketing.page-header :eyebrow="__('blog.eyebrow')" :title="__('blog.headline')" :body="__('blog.subheadline')" />

<section class="section">
    <div class="shell stack-l">
        <form method="GET" class="spread">
            <div class="row-tight">
                <a href="{{ route('blog') }}" class="chip {{ request('category') ? '' : 'is-active' }}"
                   style="{{ request('category') ? '' : 'border-color:var(--brand);color:var(--brand)' }}">{{ __('blog.all') }}</a>
                @foreach ($categories as $category)
                    <a href="{{ route('blog', ['category' => $category->slug]) }}" class="chip"
                       style="{{ request('category') === $category->slug ? 'border-color:var(--brand);color:var(--brand)' : '' }}">
                        {{ $category->name }} <span class="faint">{{ $category->posts_count }}</span>
                    </a>
                @endforeach
            </div>

            <div class="row-tight">
                <label class="visually-hidden" for="blogSearch">{{ __('common.search') }}</label>
                <input id="blogSearch" class="input" type="search" name="q" value="{{ request('q') }}"
                       placeholder="{{ __('blog.search_placeholder') }}" style="width:240px" data-search-submit>
                @if (request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
            </div>
        </form>

        @if ($featured && ! request('q') && ! request('category'))
            <a href="{{ route('blog.show', $featured) }}" class="panel grid grid-2" style="gap:0;overflow:hidden">
                <img src="{{ $featured->cover_url }}" alt="" style="width:100%;height:100%;object-fit:cover;min-height:280px">
                <div class="panel-pad stack-s" style="align-content:center">
                    <span class="badge badge-signal">{{ __('blog.featured') }}</span>
                    <h2 class="t-2">{{ $featured->title }}</h2>
                    <p class="lede">{{ Str::limit($featured->excerpt, 180) }}</p>
                    <div class="row-tight t-micro faint">
                        <span>{{ $featured->author?->name }}</span><span aria-hidden="true">·</span>
                        <time datetime="{{ $featured->published_at?->toDateString() }}">{{ $featured->published_at?->translatedFormat('j M Y') }}</time>
                    </div>
                </div>
            </a>
        @endif

        @if ($posts->isEmpty())
            <x-empty :title="__('blog.empty_title')" :body="__('blog.empty_body')" />
        @else
            <div class="grid grid-3">
                @foreach ($posts as $post)
                    @include('marketing.partials.post-card', ['post' => $post])
                @endforeach
            </div>

            {{ $posts->links('partials.pagination') }}
        @endif
    </div>
</section>
@endsection
