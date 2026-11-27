@extends('layouts.marketing')
@section('title', $post->meta_title ?: $post->title)
@section('description', $post->meta_description ?: $post->excerpt)
@section('og_type', 'article')
@section('og_image', $post->cover_url)

@section('content')
<article>
    <header class="section--tight canvas-grid" style="border-bottom:1px solid var(--rule)">
        <div class="shell stack" style="max-width:70ch">
            <nav class="crumbs" aria-label="{{ __('common.breadcrumb') }}">
                <a href="{{ route('blog') }}">{{ __('nav.insights') }}</a>
                <span aria-hidden="true">/</span>
                @if ($post->category)<a href="{{ route('blog', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>@endif
            </nav>

            <h1 class="t-1">{{ $post->title }}</h1>
            <p class="lede">{{ $post->excerpt }}</p>

            <div class="row-tight">
                @if ($post->author?->avatar_path)
                    <img src="{{ $post->author->avatar_url }}" alt="" class="avatar">
                @else
                    <span class="avatar avatar-initials">{{ initials_of($post->author?->name) }}</span>
                @endif
                <div class="t-small">
                    <div style="font-weight:600">{{ $post->author?->name }}</div>
                    <div class="t-micro faint">
                        <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j F Y') }}</time>
                        · {{ __('marketing.reading_time', ['minutes' => $post->reading_minutes]) }}
                    </div>
                </div>
            </div>
        </div>
    </header>

    @if ($post->cover_path)
        <div class="shell" style="margin-top:-1px">
            <img src="{{ $post->cover_url }}" alt="" class="figure ratio-16-9" style="width:100%;object-fit:cover;margin-top:32px">
        </div>
    @endif

    <div class="section">
        <div class="shell grid grid-sidebar" style="align-items:start;gap:48px">
            <div class="prose">
                {!! $post->body !!}

                @if ($post->tags->isNotEmpty())
                    <div class="row-tight" style="margin-top:36px">
                        @foreach ($post->tags as $tag)
                            <span class="badge">{{ $tag->name }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="stack">
                <div class="panel panel-pad stack-s">
                    <h3 class="t-4">{{ __('blog.share') }}</h3>
                    <div class="row-tight">
                        <button class="btn btn-outline btn-sm" data-copy="{{ url()->current() }}">{{ __('blog.copy_link') }}</button>
                        <a class="btn btn-outline btn-sm" target="_blank" rel="noopener"
                           href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}">LinkedIn</a>
                    </div>
                </div>

                <div class="callout">
                    <p class="t-small" style="margin:0 0 12px">{{ __('blog.cta_body') }}</p>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('marketing.hero_cta_primary') }}</a>
                </div>
            </aside>
        </div>
    </div>
</article>

@if ($related->isNotEmpty())
<section class="section section--paper">
    <div class="shell">
        <h2 class="t-2" style="margin-bottom:24px">{{ __('blog.related') }}</h2>
        <div class="grid grid-3">
            @foreach ($related as $other)
                @include('marketing.partials.post-card', ['post' => $other])
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
