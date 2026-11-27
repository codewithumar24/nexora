@props(['eyebrow' => null, 'title', 'body' => null, 'actions' => null])

<section class="page-hero mesh canvas-grid">
    <span class="mesh-orb" aria-hidden="true"></span>
    <div class="shell">
        <div class="stack enter enter-1" style="max-width:760px;gap:18px">
            @if ($eyebrow)<span class="badge badge-brand" style="justify-self:start"><span class="dot dot-live" aria-hidden="true"></span>{{ $eyebrow }}</span>@endif
            <h1>{{ $title }}</h1>
            @if ($body)<p class="lede">{{ $body }}</p>@endif
            @if ($actions)<div class="row" style="margin-top:6px">{{ $actions }}</div>@endif
        </div>
    </div>
</section>
