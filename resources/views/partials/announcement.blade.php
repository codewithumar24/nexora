@if ($liveAnnouncement ?? null)
    <div class="strip" @if ($liveAnnouncement->style === 'critical') style="background:var(--signal)" @endif>
        <div class="shell strip-inner">
            <span class="dot dot-live" aria-hidden="true"></span>
            <span>{{ $liveAnnouncement->title }}</span>
            @if ($liveAnnouncement->link_url)
                <a href="{{ $liveAnnouncement->link_url }}">{{ $liveAnnouncement->link_label ?? __('common.read_more') }}</a>
            @endif
        </div>
    </div>
@endif
