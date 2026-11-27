@extends('layouts.app')
@section('title', __('nav.announcements'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.announcements_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.announcements_subheadline') }}</p>
    </div>
    <button class="btn btn-primary" data-modal-open="announcementModal">{{ __('admin.new_announcement') }}</button>
@endsection

@section('content')
<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.announcement') }}</th><th>{{ __('admin.audience') }}</th><th>{{ __('admin.style') }}</th>
                       <th>{{ __('admin.window') }}</th><th>{{ __('common.status') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($announcements as $announcement)
                    <tr>
                        <td>
                            <div class="t-small" style="font-weight:600">{{ $announcement->title }}</div>
                            <div class="t-micro faint">{{ Str::limit($announcement->body, 70) }}</div>
                        </td>
                        <td class="t-micro">{{ __('admin.audience_'.$announcement->audience) }}</td>
                        <td><span class="badge badge-{{ $announcement->style === 'critical' ? 'signal' : ($announcement->style === 'success' ? 'positive' : ($announcement->style === 'warning' ? 'caution' : 'brand')) }}">{{ $announcement->style }}</span></td>
                        <td class="t-micro">
                            {{ $announcement->starts_at?->translatedFormat('j M') ?? '—' }} – {{ $announcement->ends_at?->translatedFormat('j M') ?? '∞' }}
                        </td>
                        <td><x-status :status="$announcement->isLive() ? 'active' : 'draft'" /></td>
                        <td class="num-cell">
                            <form method="POST" action="{{ route('admin.system.announcements.destroy', $announcement) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.announcement_delete_confirm') }}">{{ __('common.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty :title="__('admin.no_announcements')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="overlay" id="announcementModal" role="dialog" aria-modal="true" aria-labelledby="annTitle">
    <form method="POST" action="{{ route('admin.system.announcements.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="annTitle">{{ __('admin.new_announcement') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="title" :label="__('admin.announcement_title')" required id="annTitleField" />
            <x-field name="body" type="textarea" :label="__('admin.announcement_body')" rows="2" maxlength="600" id="annBody" />
            <div class="grid grid-2" style="gap:12px">
                <x-field name="link_url" type="url" :label="__('admin.link_url')" id="annUrl" />
                <x-field name="link_label" :label="__('admin.link_label')" id="annLabel" />
            </div>
            <div class="grid grid-2" style="gap:12px">
                <x-field name="audience" :label="__('admin.audience')" required id="annAudience"
                         :options="['all' => __('admin.audience_all'), 'guests' => __('admin.audience_guests'), 'users' => __('admin.audience_users'), 'admins' => __('admin.audience_admins')]" />
                <x-field name="style" :label="__('admin.style')" required id="annStyle"
                         :options="['info' => 'info', 'success' => 'success', 'warning' => 'warning', 'critical' => 'critical']" />
            </div>
            <div class="grid grid-2" style="gap:12px">
                <x-field name="starts_at" type="datetime-local" :label="__('admin.starts')" id="annStart" />
                <x-field name="ends_at" type="datetime-local" :label="__('admin.expires')" id="annEnd" />
            </div>
            <div class="row-tight">
                <label class="check"><input type="checkbox" name="is_active" value="1" checked><span>{{ __('status.active') }}</span></label>
                <label class="check"><input type="checkbox" name="is_dismissible" value="1" checked><span>{{ __('admin.dismissible') }}</span></label>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
