@extends('layouts.app')
@section('title', __('nav.subscribers'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.subscribers_headline') }}</h1>
        <p class="muted t-small">
            {{ __('admin.subscribers_counts', ['active' => number_format($counts['active']), 'gone' => number_format($counts['unsubscribed'])]) }}
        </p>
    </div>
@endsection

@section('content')
<div class="panel panel-pad" style="margin-bottom:16px">
    <form method="GET">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search_email') }}" data-search-submit>
    </form>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table table-compact">
            <thead><tr><th>{{ __('auth.email') }}</th><th>{{ __('contact.field_name') }}</th><th>{{ __('common.language') }}</th>
                       <th>{{ __('admin.source') }}</th><th>{{ __('admin.joined') }}</th><th>{{ __('common.status') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($subscribers as $subscriber)
                    <tr>
                        <td class="t-small">{{ $subscriber->email }}</td>
                        <td class="t-micro">{{ $subscriber->name ?? '—' }}</td>
                        <td class="t-micro">{{ $subscriber->locale }}</td>
                        <td class="t-micro">{{ $subscriber->source }}</td>
                        <td class="t-micro">{{ $subscriber->created_at->translatedFormat('j M Y') }}</td>
                        <td><x-status :status="$subscriber->unsubscribed_at ? 'expired' : 'active'" /></td>
                        <td class="num-cell">
                            <form method="POST" action="{{ route('admin.support.subscribers.destroy', $subscriber) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.subscriber_delete_confirm') }}">&times;</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty :title="__('admin.no_subscribers')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($subscribers->hasPages())<div class="panel-foot">{{ $subscribers->links('partials.pagination') }}</div>@endif
</section>
@endsection
