@extends('layouts.app')
@section('title', __('nav.activity'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.activity_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.activity_subheadline', ['days' => config('nexora.security.activity_retention_days')]) }}</p>
    </div>
@endsection

@section('content')
<div class="panel panel-pad" style="margin-bottom:16px">
    <form method="GET" class="row" style="gap:12px">
        <input class="input" type="search" name="action" value="{{ request('action') }}"
               placeholder="{{ __('admin.filter_by_action') }}" style="flex:1" data-search-submit>
    </form>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table table-compact">
            <thead><tr><th>{{ __('security.when') }}</th><th>{{ __('admin.person') }}</th><th>{{ __('admin.action') }}</th>
                       <th>{{ __('common.description') }}</th><th>{{ __('admin.ip') }}</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="t-micro">{{ $log->created_at->translatedFormat('j M, H:i') }}</td>
                        <td class="t-micro">{{ $log->user?->name ?? __('admin.system') }}</td>
                        <td><code class="t-micro">{{ $log->action }}</code></td>
                        <td class="t-micro">{{ Str::limit($log->description, 80) }}</td>
                        <td class="t-micro num">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty :title="__('admin.no_activity')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())<div class="panel-foot">{{ $logs->links('partials.pagination') }}</div>@endif
</section>
@endsection
