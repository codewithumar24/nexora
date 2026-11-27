@extends('layouts.app')
@section('title', $ticket->subject)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.support.tickets') }}">{{ __('nav.tickets') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ $ticket->subject }}</h1>
        <div class="row-tight">
            <span class="t-micro num faint">{{ $ticket->reference }}</span>
            <x-status :status="$ticket->status" />
            <span class="badge">{{ __('admin.priority_'.$ticket->priority) }}</span>
        </div>
    </div>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <div class="stack">
        <section class="panel">
            <div class="panel-body">
                <div class="row-tight" style="margin-bottom:10px">
                    <span class="avatar avatar-sm avatar-initials">{{ $ticket->user?->initials }}</span>
                    <div>
                        <div class="t-small" style="font-weight:600">{{ $ticket->user?->name }}</div>
                        <div class="t-micro faint">{{ $ticket->created_at->translatedFormat('j M Y, H:i') }}</div>
                    </div>
                </div>
                <p style="white-space:pre-line">{{ $ticket->body }}</p>
            </div>
        </section>

        @foreach ($ticket->replies as $reply)
            <section class="panel" style="{{ $reply->is_internal ? 'background:var(--caution-wash);border-color:#E4D0A8' : '' }}">
                <div class="panel-body">
                    <div class="spread" style="margin-bottom:10px">
                        <div class="row-tight">
                            <span class="avatar avatar-sm avatar-initials">{{ $reply->user?->initials }}</span>
                            <div>
                                <div class="t-small" style="font-weight:600">{{ $reply->user?->name }}</div>
                                <div class="t-micro faint">{{ $reply->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                        @if ($reply->is_internal)<span class="badge badge-caution">{{ __('admin.internal_only') }}</span>@endif
                    </div>
                    <p style="white-space:pre-line">{{ $reply->body }}</p>
                </div>
            </section>
        @endforeach

        @permission('support.reply')
        <form method="POST" action="{{ route('admin.support.tickets.reply', $ticket) }}" class="panel" data-pending>
            @csrf
            <div class="panel-head"><h2 class="t-4">{{ __('admin.add_reply') }}</h2></div>
            <div class="panel-body stack">
                <x-field name="body" type="textarea" :label="__('admin.message')" required rows="6" id="ticketReply" />
                <div class="row spread">
                    <label class="check"><input type="checkbox" name="is_internal" value="1"><span class="t-small">{{ __('admin.internal_note_only') }}</span></label>
                    <div class="row-tight">
                        <select class="select" name="status" style="width:auto">
                            @foreach (['open', 'pending', 'resolved', 'closed'] as $option)
                                <option value="{{ $option }}" @selected($ticket->status === $option)>{{ __('status.'.$option, [], null) ?: ucfirst($option) }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary" data-pending="{{ __('common.sending') }}">{{ __('admin.post_reply') }}</button>
                    </div>
                </div>
            </div>
        </form>
        @endpermission
    </div>

    <aside class="panel panel-pad stack-s">
        <h2 class="t-4">{{ __('admin.ticket_details') }}</h2>
        <dl class="stack-s">
            <div class="stat-row"><dt>{{ __('admin.person') }}</dt><dd class="t-small">{{ $ticket->user?->name }}</dd></div>
            <div class="stat-row"><dt>{{ __('auth.email') }}</dt><dd class="t-small">{{ $ticket->user?->email }}</dd></div>
            <div class="stat-row"><dt>{{ __('admin.category') }}</dt><dd class="t-small">{{ $ticket->category ?? '—' }}</dd></div>
            <div class="stat-row"><dt>{{ __('admin.assigned_to') }}</dt><dd class="t-small">{{ $ticket->assignee?->name ?? __('admin.unassigned') }}</dd></div>
            <div class="stat-row"><dt>{{ __('admin.first_response') }}</dt><dd class="t-small">{{ $ticket->first_response_at?->diffForHumans() ?? '—' }}</dd></div>
        </dl>
    </aside>
</div>
@endsection
