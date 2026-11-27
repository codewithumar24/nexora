@extends('layouts.app')
@section('title', __('nav.enquiries'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.messages_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.messages_subheadline') }}</p>
    </div>
@endsection

@section('content')
<div class="grid grid-3" style="margin-bottom:20px">
    @foreach (['new', 'in_progress', 'replied'] as $key)
        <a href="{{ route('admin.support.messages', ['status' => $key]) }}" class="panel kpi">
            <div class="kpi-label">{{ __('status.'.$key) }}</div>
            <div class="kpi-value num">{{ $counts[$key] }}</div>
        </a>
    @endforeach
</div>

<div class="panel panel-pad" style="margin-bottom:16px">
    <form method="GET" class="row" style="gap:12px">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search_messages') }}" style="flex:1" data-search-submit>
        <select class="select" name="status" style="width:auto" data-auto-submit>
            <option value="">{{ __('admin.all_statuses') }}</option>
            @foreach (['new', 'in_progress', 'replied', 'closed', 'spam'] as $option)
                <option value="{{ $option }}" @selected(request('status') === $option)>{{ __('status.'.$option, [], null) ?: ucfirst($option) }}</option>
            @endforeach
        </select>
    </form>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.from') }}</th><th>{{ __('contact.field_subject') }}</th><th>{{ __('contact.field_interest') }}</th>
                       <th>{{ __('admin.assigned_to') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.received') }}</th></tr></thead>
            <tbody>
                @forelse ($messages as $message)
                    <tr>
                        <td>
                            <a href="{{ route('admin.support.messages.show', $message) }}">
                                <div class="t-small" style="font-weight:600">{{ $message->name }}</div>
                                <div class="t-micro faint">{{ $message->email }}@if ($message->company) · {{ $message->company }}@endif</div>
                            </a>
                        </td>
                        <td class="t-small">{{ Str::limit($message->subject, 50) }}</td>
                        <td>@if ($message->interest)<span class="badge">{{ __('contact.interest_'.$message->interest) }}</span>@endif</td>
                        <td class="t-micro">{{ $message->assignee?->name ?? '—' }}</td>
                        <td><x-status :status="$message->status" /></td>
                        <td class="t-micro">{{ $message->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty :title="__('admin.no_messages_title')" :body="__('admin.no_messages_body')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($messages->hasPages())<div class="panel-foot">{{ $messages->links('partials.pagination') }}</div>@endif
</section>
@endsection
