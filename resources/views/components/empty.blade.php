@props(['title', 'body' => null, 'action' => null])

<div class="empty">
    <h3 class="t-4">{{ $title }}</h3>
    @if ($body)<p class="t-small" style="max-width:46ch">{{ $body }}</p>@endif
    @if ($action)<div style="margin-top:6px">{{ $action }}</div>@endif
</div>
