<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach (['home', 'features', 'solutions', 'integrations', 'pricing', 'about', 'careers', 'blog', 'contact'] as $named)
    <url>
        <loc>{{ route($named) }}</loc>
        <changefreq>weekly</changefreq>
        <priority>{{ $named === 'home' ? '1.0' : '0.8' }}</priority>
    </url>
    @endforeach

    @foreach ($posts as $post)
    <url>
        <loc>{{ route('blog.show', $post) }}</loc>
        <lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
    @endforeach

    @foreach ($studies as $study)
    <url>
        <loc>{{ route('case-study', $study) }}</loc>
        <lastmod>{{ $study->updated_at->toAtomString() }}</lastmod>
        <priority>0.6</priority>
    </url>
    @endforeach

    @foreach ($pages as $page)
    <url>
        <loc>{{ route('page', $page->slug) }}</loc>
        <lastmod>{{ $page->updated_at->toAtomString() }}</lastmod>
        <priority>0.4</priority>
    </url>
    @endforeach
</urlset>
