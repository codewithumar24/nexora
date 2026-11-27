@extends('layouts.app')
@section('title', __('nav.articles'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.posts_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.posts_subheadline') }}</p>
    </div>
    @permission('posts.create')<a href="{{ route('admin.content.posts.create') }}" class="btn btn-primary">{{ __('admin.new_post') }}</a>@endpermission
@endsection

@section('content')
<div class="panel panel-pad" style="margin-bottom:16px">
    <form method="GET" class="row" style="gap:12px">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search_posts') }}" style="flex:1" data-search-submit>
        <select class="select" name="status" style="width:auto" data-auto-submit>
            <option value="">{{ __('admin.all_statuses') }}</option>
            @foreach (['draft', 'scheduled', 'published', 'archived'] as $option)
                <option value="{{ $option }}" @selected(request('status') === $option)>{{ __('status.'.$option, [], null) ?: ucfirst($option) }}</option>
            @endforeach
        </select>
    </form>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.article') }}</th><th>{{ __('admin.category') }}</th><th>{{ __('admin.author') }}</th>
                       <th>{{ __('common.status') }}</th><th class="num-cell">{{ __('admin.views') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($posts as $post)
                    <tr>
                        <td>
                            <div class="t-small" style="font-weight:600">{{ $post->title }}</div>
                            <div class="t-micro faint">{{ $post->published_at?->translatedFormat('j M Y') ?? __('admin.unscheduled') }} · {{ $post->reading_minutes }} min</div>
                        </td>
                        <td>@if ($post->category)<span class="badge" style="color:{{ $post->category->color }}">{{ $post->category->name }}</span>@endif</td>
                        <td class="t-micro">{{ $post->author?->name }}</td>
                        <td><x-status :status="$post->status" /></td>
                        <td class="num-cell t-small num">{{ compact_number($post->view_count) }}</td>
                        <td class="num-cell">
                            <div class="row-tight" style="justify-content:flex-end">
                                <a href="{{ route('blog.show', $post) }}" class="btn btn-quiet btn-sm" target="_blank" rel="noopener">{{ __('common.view') }}</a>
                                @permission('posts.update')<a href="{{ route('admin.content.posts.edit', $post) }}" class="btn btn-outline btn-sm">{{ __('common.edit') }}</a>@endpermission
                                @permission('posts.delete')
                                    <form method="POST" action="{{ route('admin.content.posts.destroy', $post) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.post_delete_confirm') }}">&times;</button>
                                    </form>
                                @endpermission
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty :title="__('admin.no_posts_title')" :body="__('admin.no_posts_body')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($posts->hasPages())<div class="panel-foot">{{ $posts->links('partials.pagination') }}</div>@endif
</section>
@endsection
