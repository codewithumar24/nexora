@extends('layouts.app')
@section('title', __('nav.audit'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.audit_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.audit_subheadline') }}</p>
    </div>
@endsection

@section('content')
<div class="panel panel-pad" style="margin-bottom:16px">
    <form method="GET" class="row" style="gap:12px">
        <input class="input" type="search" name="model" value="{{ request('model') }}"
               placeholder="{{ __('admin.filter_by_model') }}" style="flex:1" data-search-submit>
        <select class="select" name="event" style="width:auto" data-auto-submit>
            <option value="">{{ __('admin.all_events') }}</option>
            @foreach (['created', 'updated', 'deleted', 'restored'] as $option)
                <option value="{{ $option }}" @selected(request('event') === $option)>{{ __('admin.event_'.$option) }}</option>
            @endforeach
        </select>
    </form>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table table-compact">
            <thead><tr><th>{{ __('security.when') }}</th><th>{{ __('admin.person') }}</th><th>{{ __('admin.event') }}</th>
                       <th>{{ __('admin.record') }}</th><th>{{ __('admin.changed_fields') }}</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="t-micro">{{ $log->created_at->translatedFormat('j M, H:i') }}</td>
                        <td class="t-micro">{{ $log->user?->name ?? __('admin.system') }}</td>
                        <td><span class="badge">{{ __('admin.event_'.$log->event) }}</span></td>
                        <td class="t-micro">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                        <td class="t-micro faint">{{ implode(', ', $log->changedKeys()) ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty :title="__('admin.no_audit')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())<div class="panel-foot">{{ $logs->links('partials.pagination') }}</div>@endif
</section>
@endsection
