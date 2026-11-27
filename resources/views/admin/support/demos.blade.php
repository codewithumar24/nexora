@extends('layouts.app')
@section('title', __('nav.demo_requests'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.demos_headline') }}</h1>
@endsection

@section('content')
<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.person') }}</th><th>{{ __('auth.company') }}</th><th>{{ __('admin.scheduled_for') }}</th>
                       <th>{{ __('admin.owner') }}</th><th>{{ __('common.status') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($requests as $demo)
                    <tr>
                        <td>
                            <div class="t-small" style="font-weight:600">{{ $demo->name }}</div>
                            <div class="t-micro faint">{{ $demo->work_email }}</div>
                        </td>
                        <td class="t-micro">{{ $demo->company }}@if ($demo->company_size) · {{ $demo->company_size }}@endif</td>
                        <td class="t-micro">{{ $demo->scheduled_for?->translatedFormat('j M Y, H:i') ?? $demo->preferred_slot ?? '—' }}</td>
                        <td class="t-micro">{{ $demo->owner?->name ?? '—' }}</td>
                        <td><x-status :status="$demo->status" /></td>
                        <td class="num-cell">
                            <form method="POST" action="{{ route('admin.support.demos.update', $demo) }}" class="row-tight" style="justify-content:flex-end">
                                @csrf @method('PUT')
                                <input type="hidden" name="owner_id" value="{{ $demo->owner_id }}">
                                <input class="input" type="datetime-local" name="scheduled_for"
                                       value="{{ $demo->scheduled_for?->format('Y-m-d\TH:i') }}" style="width:190px;padding-block:6px">
                                <select class="select" name="status" style="width:auto;padding-block:6px">
                                    @foreach (['requested', 'scheduled', 'completed', 'no_show', 'cancelled'] as $option)
                                        <option value="{{ $option }}" @selected($demo->status === $option)>{{ __('admin.demo_'.$option) }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-outline btn-sm">{{ __('common.save') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty :title="__('admin.no_demos')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($requests->hasPages())<div class="panel-foot">{{ $requests->links('partials.pagination') }}</div>@endif
</section>
@endsection
