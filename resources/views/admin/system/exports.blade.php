@extends('layouts.app')
@section('title', __('nav.exports'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.exports_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.exports_subheadline', ['days' => config('nexora.exports.retention_days')]) }}</p>
    </div>
    <button class="btn btn-primary" data-modal-open="exportModal">{{ __('admin.new_export') }}</button>
@endsection

@section('content')
<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.resource') }}</th><th>{{ __('reports.format') }}</th><th>{{ __('admin.requested_by') }}</th>
                       <th class="num-cell">{{ __('admin.rows') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.expires') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($exports as $export)
                    <tr>
                        <td>
                            <div class="t-small" style="font-weight:600">{{ __('admin.resource_'.$export->resource, [], null) ?: str_replace('_', ' ', $export->resource) }}</div>
                            <div class="t-micro faint">{{ $export->created_at->diffForHumans() }}</div>
                        </td>
                        <td class="t-micro">{{ strtoupper($export->format) }}</td>
                        <td class="t-micro">{{ $export->user?->name }}</td>
                        <td class="num-cell t-small num">{{ $export->row_count ? number_format($export->row_count) : '—' }}</td>
                        <td>
                            <x-status :status="$export->status" />
                            @if ($export->error_message)<div class="t-micro" style="color:var(--signal)">{{ Str::limit($export->error_message, 40) }}</div>@endif
                        </td>
                        <td class="t-micro">{{ $export->expires_at?->translatedFormat('j M Y') }}</td>
                        <td class="num-cell">
                            <div class="row-tight" style="justify-content:flex-end">
                                @if ($export->isDownloadable())
                                    <a href="{{ route('admin.exports.download', $export) }}" class="btn btn-outline btn-sm">{{ __('common.download') }}</a>
                                @endif
                                <form method="POST" action="{{ route('admin.exports.destroy', $export) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.export_delete_confirm') }}">&times;</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty :title="__('admin.no_exports_title')" :body="__('admin.no_exports_body')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($exports->hasPages())<div class="panel-foot">{{ $exports->links('partials.pagination') }}</div>@endif
</section>

<div class="overlay" id="exportModal" role="dialog" aria-modal="true" aria-labelledby="exportTitle">
    <form method="POST" action="{{ route('admin.exports.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="exportTitle">{{ __('admin.new_export') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="resource" :label="__('admin.resource')" required id="exportResource"
                     :options="collect($resources)->mapWithKeys(fn ($r) => [$r => __('admin.resource_'.$r, [], null) ?: str_replace('_', ' ', $r)])->all()" />
            <x-field name="format" :label="__('reports.format')" required id="exportFormat"
                     :options="['csv' => 'CSV', 'json' => 'JSON']" :value="'csv'" />
            <div class="grid grid-2" style="gap:12px">
                <x-field name="from" type="date" :label="__('admin.from_date')" id="exportFrom" />
                <x-field name="to" type="date" :label="__('admin.to_date')" id="exportTo" />
            </div>
            <p class="hint">{{ __('admin.export_hint', ['cap' => number_format(config('nexora.exports.row_cap'))]) }}</p>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('admin.queue_export') }}</button>
        </div>
    </form>
</div>
@endsection
