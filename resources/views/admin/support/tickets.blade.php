@extends('layouts.app')
@section('title', __('nav.tickets'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.tickets_headline') }}</h1>
@endsection

@section('content')
<div class="panel panel-pad" style="margin-bottom:16px">
    <form method="GET" class="row" style="gap:12px">
        <select class="select" name="status" style="width:auto" data-auto-submit>
            <option value="">{{ __('admin.all_statuses') }}</option>
            @foreach (['open', 'pending', 'resolved', 'closed'] as $option)
                <option value="{{ $option }}" @selected(request('status') === $option)>{{ __('status.'.$option, [], null) ?: ucfirst($option) }}</option>
            @endforeach
        </select>
        <select class="select" name="priority" style="width:auto" data-auto-submit>
            <option value="">{{ __('admin.all_priorities') }}</option>
            @foreach (['low', 'normal', 'high', 'urgent'] as $option)
                <option value="{{ $option }}" @selected(request('priority') === $option)>{{ __('admin.priority_'.$option) }}</option>
            @endforeach
        </select>
    </form>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.ticket') }}</th><th>{{ __('admin.person') }}</th><th>{{ __('admin.priority') }}</th>
                       <th>{{ __('admin.assigned_to') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.opened') }}</th></tr></thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    <tr>
                        <td>
                            <a href="{{ route('admin.support.tickets.show', $ticket) }}">
                                <div class="t-small" style="font-weight:600">{{ $ticket->subject }}</div>
                                <div class="t-micro faint num">{{ $ticket->reference }}</div>
                            </a>
                        </td>
                        <td class="t-micro">{{ $ticket->user?->name }}</td>
                        <td>
                            <span class="badge {{ in_array($ticket->priority, ['high', 'urgent']) ? 'badge-signal' : '' }}">
                                {{ __('admin.priority_'.$ticket->priority) }}
                            </span>
                        </td>
                        <td class="t-micro">{{ $ticket->assignee?->name ?? '—' }}</td>
                        <td><x-status :status="$ticket->status" /></td>
                        <td class="t-micro">{{ $ticket->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty :title="__('admin.no_tickets')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tickets->hasPages())<div class="panel-foot">{{ $tickets->links('partials.pagination') }}</div>@endif
</section>
@endsection
