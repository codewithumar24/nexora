@extends('layouts.app')
@section('title', __('nav.messages_log'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.messages_log_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.messages_log_subheadline') }}</p>
    </div>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <section class="panel">
        <header class="panel-head">
            <h2 class="t-4">{{ __('admin.email_log') }}</h2>
            <form method="GET">
                <select class="select t-small" name="status" style="width:auto;padding-block:6px" data-auto-submit>
                    <option value="">{{ __('admin.all_statuses') }}</option>
                    @foreach (['queued', 'sent', 'failed'] as $option)
                        <option value="{{ $option }}" @selected(request('status') === $option)>{{ __('status.'.$option, [], null) ?: ucfirst($option) }}</option>
                    @endforeach
                </select>
            </form>
        </header>
        <div class="table-wrap">
            <table class="table table-compact">
                <thead><tr><th>{{ __('security.when') }}</th><th>{{ __('admin.to') }}</th><th>{{ __('contact.field_subject') }}</th><th>{{ __('common.status') }}</th></tr></thead>
                <tbody>
                    @forelse ($emails as $email)
                        <tr>
                            <td class="t-micro">{{ $email->created_at->translatedFormat('j M, H:i') }}</td>
                            <td class="t-micro">{{ $email->to_email }}</td>
                            <td class="t-micro">{{ Str::limit($email->subject, 60) }}</td>
                            <td>
                                <x-status :status="$email->status" />
                                @if ($email->error)<div class="t-micro" style="color:var(--signal)">{{ Str::limit($email->error, 40) }}</div>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty :title="__('admin.no_emails')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($emails->hasPages())<div class="panel-foot">{{ $emails->links('partials.pagination') }}</div>@endif
    </section>

    <aside class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('admin.sms_log') }}</h2></header>
        <div class="panel-body stack-s">
            @forelse ($sms as $message)
                <div class="stack-s" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                    <div class="spread">
                        <span class="t-small num">{{ mask_phone($message->to_number) }}</span>
                        <x-status :status="$message->status" />
                    </div>
                    <div class="t-micro faint">{{ $message->purpose }} · {{ $message->created_at->diffForHumans() }}</div>
                </div>
            @empty
                <p class="t-small muted">{{ __('admin.no_sms') }}</p>
            @endforelse
        </div>
    </aside>
</div>
@endsection
