@extends('layouts.app')
@section('title', $message->subject)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.support.messages') }}">{{ __('nav.enquiries') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ $message->subject }}</h1>
        <div class="row-tight">
            <x-status :status="$message->status" />
            <span class="t-micro faint">{{ $message->created_at->translatedFormat('j M Y, H:i') }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.support.messages.status', $message) }}" class="row-tight">
        @csrf @method('PATCH')
        <select class="select" name="status" style="width:auto" data-auto-submit>
            @foreach (['new', 'in_progress', 'replied', 'closed', 'spam'] as $option)
                <option value="{{ $option }}" @selected($message->status === $option)>{{ __('status.'.$option, [], null) ?: ucfirst($option) }}</option>
            @endforeach
        </select>
    </form>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <div class="stack">
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ __('admin.original_message') }}</h2></header>
            <div class="panel-body">
                <p style="white-space:pre-line">{{ $message->message }}</p>
            </div>
        </section>

        @permission('support.reply')
        <form method="POST" action="{{ route('admin.support.messages.reply', $message) }}" class="panel" data-pending>
            @csrf
            <div class="panel-head"><h2 class="t-4">{{ __('admin.reply') }}</h2></div>
            <div class="panel-body stack">
                <x-field name="reply" type="textarea" :label="__('admin.reply_to', ['email' => $message->email])"
                         required rows="8" id="replyBody" :hint="__('admin.reply_hint')" />
                <x-field name="internal_note" type="textarea" :label="__('admin.internal_note')" :value="$message->internal_note"
                         rows="2" id="internalNote" :hint="__('admin.internal_note_hint')" />
            </div>
            <div class="panel-foot" style="display:flex;justify-content:flex-end">
                <button class="btn btn-primary" data-pending="{{ __('common.sending') }}">{{ __('admin.send_reply') }}</button>
            </div>
        </form>
        @endpermission
    </div>

    <aside class="stack">
        <section class="panel panel-pad stack-s">
            <h2 class="t-4">{{ __('admin.contact_details') }}</h2>
            <dl class="stack-s">
                <div class="stat-row"><dt>{{ __('contact.field_name') }}</dt><dd class="t-small">{{ $message->name }}</dd></div>
                <div class="stat-row"><dt>{{ __('auth.email') }}</dt><dd class="t-small"><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd></div>
                @if ($message->phone)<div class="stat-row"><dt>{{ __('auth.phone') }}</dt><dd class="t-small">{{ $message->phone }}</dd></div>@endif
                @if ($message->company)<div class="stat-row"><dt>{{ __('auth.company') }}</dt><dd class="t-small">{{ $message->company }}</dd></div>@endif
                <div class="stat-row"><dt>{{ __('admin.ip') }}</dt><dd class="t-micro num">{{ $message->ip_address }}</dd></div>
                <div class="stat-row"><dt>{{ __('admin.source') }}</dt><dd class="t-micro">{{ $message->source }}</dd></div>
            </dl>
        </section>

        <form method="POST" action="{{ route('admin.support.messages.assign', $message) }}" class="panel panel-pad stack-s">
            @csrf
            <h2 class="t-4">{{ __('admin.assign') }}</h2>
            <x-field name="assigned_to" :label="__('admin.owner')" :value="$message->assigned_to"
                     :options="$agents->pluck('name', 'id')->all()" :placeholder="__('auth.select')" id="assignTo" />
            <button class="btn btn-outline btn-sm">{{ __('common.save') }}</button>
        </form>
    </aside>
</div>
@endsection
