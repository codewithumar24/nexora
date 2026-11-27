@props(['post'])

<a href="{{ route('blog.show', $post) }}" class="panel stack-s" style="overflow:hidden">
    <div class="post-cover"><img src="{{ $post->cover_url }}" alt="" class="ratio-16-9" style="width:100%;object-fit:cover" loading="lazy"></div>

    <div class="panel-pad stack-s">
        @if ($post->category)
            <span class="badge" style="color:{{ $post->category->color }}">{{ $post->category->name }}</span>
        @endif

        <h3 class="t-3" style="font-size:1.1875rem">{{ $post->title }}</h3>
        <p class="muted" style="margin:0">{{ Str::limit($post->excerpt, 110) }}</p>

        <div class="row-tight t-micro faint" style="margin-top:4px">
            <span>{{ $post->author?->name }}</span>
            <span aria-hidden="true">·</span>
            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j M Y') }}</time>
            <span aria-hidden="true">·</span>
            <span>{{ __('marketing.reading_time', ['minutes' => $post->reading_minutes]) }}</span>
        </div>
    </div>
</a>
