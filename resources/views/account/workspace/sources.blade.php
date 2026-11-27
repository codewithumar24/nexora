@extends('layouts.app')
@section('title', __('nav.data_sources'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('sources.headline') }}</h1>
        <p class="muted t-small">{{ __('sources.subheadline') }}</p>
    </div>
    <button class="btn btn-primary" data-modal-open="sourceModal">{{ __('sources.connect') }}</button>
@endsection

@section('content')
<section class="panel" style="margin-bottom:24px">
    <header class="panel-head"><h2 class="t-4">{{ __('sources.connected') }}</h2></header>

    @if ($sources->isEmpty())
        <div class="panel-body">
            <x-empty :title="__('sources.empty_title')" :body="__('sources.empty_body')">
                <x-slot:action><button class="btn btn-primary btn-sm" data-modal-open="sourceModal">{{ __('sources.connect') }}</button></x-slot:action>
            </x-empty>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('sources.source') }}</th>
                        <th>{{ __('sources.frequency') }}</th>
                        <th>{{ __('sources.last_sync') }}</th>
                        <th class="num-cell">{{ __('sources.rows') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sources as $source)
                        <tr>
                            <td>
                                <div class="row-tight">
                                    <span class="avatar avatar-sm avatar-initials" style="border-radius:5px">{{ initials_of($source->name) }}</span>
                                    <div>
                                        <div class="t-small" style="font-weight:600">{{ $source->name }}</div>
                                        <div class="t-micro faint">{{ $source->integration?->category ?? $source->type }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="t-micro">{{ __('sources.frequency_'.$source->sync_frequency) }}</td>
                            <td class="t-micro">{{ $source->last_synced_at?->diffForHumans() ?? __('sources.never') }}</td>
                            <td class="num-cell t-micro">{{ compact_number($source->rows_synced) }}</td>
                            <td>
                                <x-status :status="$source->status" />
                                @if ($source->last_error)<div class="t-micro" style="color:var(--signal)">{{ Str::limit($source->last_error, 40) }}</div>@endif
                            </td>
                            <td class="num-cell">
                                <form method="POST" action="{{ route('account.workspace.sources.disconnect', $source) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-quiet btn-sm" data-confirm="{{ __('sources.disconnect_confirm') }}">{{ __('sources.disconnect') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<div class="overlay" id="sourceModal" role="dialog" aria-modal="true" aria-labelledby="sourceTitle">
    <form method="POST" action="{{ route('account.workspace.sources.connect') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="sourceTitle">{{ __('sources.connect_title') }}</h2></div>
        <div class="modal-body stack">
            <div class="field">
                <label class="label" for="integrationSelect">{{ __('sources.choose') }}</label>
                <select id="integrationSelect" class="select" name="integration_id" required
                        onchange="document.getElementById('sourceName').value = this.options[this.selectedIndex].dataset.name || ''">
                    <option value="">{{ __('auth.select') }}</option>
                    @foreach ($integrations as $category => $items)
                        <optgroup label="{{ $category }}">
                            @foreach ($items as $integration)
                                <option value="{{ $integration->id }}" data-name="{{ $integration->name }}">{{ $integration->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <x-field name="name" :label="__('sources.label')" required id="sourceName" :hint="__('sources.label_hint')" />

            <x-field name="sync_frequency" :label="__('sources.frequency')" required id="sourceFrequency"
                     :options="[
                        'realtime' => __('sources.frequency_realtime'),
                        'hourly' => __('sources.frequency_hourly'),
                        'daily' => __('sources.frequency_daily'),
                        'weekly' => __('sources.frequency_weekly'),
                     ]" :value="'hourly'" />
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('sources.connect') }}</button>
        </div>
    </form>
</div>
@endsection
