{{-- Usage: @include('partials.auth-head', ['icon' => 'key', 'title' => ..., 'body' => ..., 'tone' => null]) --}}
@php
    $glyphs = [
        'key'    => '<circle cx="8" cy="15" r="4"/><path d="M10.8 12.2L20 3M16 7l3 3M14 9l2 2"/>',
        'spark'  => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5L18 18M6 18l2.5-2.5M15.5 8.5L18 6"/>',
        'lock'   => '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 118 0v3M12 14.5v2.5"/>',
        'reset'  => '<path d="M3 12a9 9 0 109-9 9.7 9.7 0 00-6.7 2.8L3 8"/><path d="M3 3v5h5"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7l8 6 8-6"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'code'   => '<rect x="3" y="6" width="18" height="12" rx="3"/><path d="M7 12h.01M10.5 12h.01M14 12h.01M17.5 12h.01"/>',
    ];
    $tone = $tone ?? null;
@endphp
<div class="auth-head">
    <span class="icon-badge is-lg {{ $tone ? 'is-'.$tone : '' }}">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $glyphs[$icon] ?? $glyphs['key'] !!}</svg>
    </span>
    <h1>{{ $title }}</h1>
    @if (! empty($body))<p class="muted" style="margin:0;font-size:1.0625rem">{{ $body }}</p>@endif
</div>
