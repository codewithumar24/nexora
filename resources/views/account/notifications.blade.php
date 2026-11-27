@extends('layouts.app')
@section('title', __('nav.notifications'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('notifications.headline') }}</h1>
        <p class="muted t-small">{{ trans_choice('notifications.unread_count', $unread, ['count' => $unread]) }}</p>
    </div>
    @if ($unread > 0)
        <form method="POST" action="{{ route('account.notifications.read-all') }}">
            @csrf
            <button class="btn btn-outline">{{ __('notifications.mark_all_read') }}</button>
        </form>
    @endif
@endsection

@section('content')
<section class="panel">
    <div class="panel-body">
        @forelse ($notifications as $notification)
            <article class="spread" style="padding-block:14px;border-bottom:1px solid var(--rule);align-items:flex-start;
                     {{ $notification->read_at ? '' : 'background:var(--brand-wash);margin-inline:-20px;padding-inline:20px' }}">
                <div style="min-width:0">
                    <div class="t-small" style="font-weight:600">{{ $notification->data['title'] ?? __('notifications.update') }}</div>
                    @if (! empty($notification->data['body']))
                        <p class="t-small muted" style="margin:4px 0 0">{{ $notification->data['body'] }}</p>
                    @endif
                    <div class="t-micro faint" style="margin-top:4px">{{ $notification->created_at->diffForHumans() }}</div>
                </div>

                <div class="row-tight">
                    @if (! empty($notification->data['url']))
                        <a href="{{ $notification->data['url'] }}" class="btn btn-outline btn-sm">{{ __('common.open') }}</a>
                    @endif
                    @if (! $notification->read_at)
                        <form method="POST" action="{{ route('account.notifications.read', $notification->id) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-quiet btn-sm">{{ __('notifications.mark_read') }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('account.notifications.destroy', $notification->id) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-quiet btn-sm" aria-label="{{ __('common.delete') }}">&times;</button>
                    </form>
                </div>
            </article>
        @empty
            <x-empty :title="__('notifications.empty_title')" :body="__('notifications.empty_body')" />
        @endforelse
    </div>

    @if ($notifications->hasPages())
        <div class="panel-foot">{{ $notifications->links('partials.pagination') }}</div>
    @endif
</section>
@endsection
