@extends('layouts.app')
@section('title', __('nav.team'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.team_headline') }}</h1>
    @permission('content.manage')<button class="btn btn-primary" data-modal-open="memberModal">{{ __('admin.new_member') }}</button>@endpermission
@endsection

@section('content')
<div class="grid grid-4">
    @forelse ($members as $member)
        <div class="panel panel-pad stack-s">
            @if ($member->photo_path)
                <img src="{{ media_url($member->photo_path, 'assets/img/avatars/placeholder.svg') }}" alt="" class="avatar avatar-lg">
            @else
                <span class="avatar avatar-lg avatar-initials">{{ initials_of($member->name) }}</span>
            @endif
            <div>
                <div class="t-4">{{ $member->name }}</div>
                <div class="t-small muted">{{ $member->role }}</div>
                @if ($member->location)<div class="t-micro faint">{{ $member->location }}</div>@endif
            </div>
            @permission('content.manage')
                <form method="POST" action="{{ route('admin.content.team.destroy', $member) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.member_delete_confirm') }}">{{ __('common.remove') }}</button>
                </form>
            @endpermission
        </div>
    @empty
        <x-empty :title="__('admin.no_team')" />
    @endforelse
</div>

<div class="overlay" id="memberModal" role="dialog" aria-modal="true" aria-labelledby="memberTitle">
    <form method="POST" action="{{ route('admin.content.team.store') }}" enctype="multipart/form-data" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="memberTitle">{{ __('admin.new_member') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="name" :label="__('admin.full_name')" required id="tmName" />
            <x-field name="role" :label="__('admin.job_role')" required id="tmRole" />
            <x-field name="location" :label="__('admin.location')" id="tmLocation" />
            <x-field name="bio" type="textarea" :label="__('account.bio')" rows="3" maxlength="600" id="tmBio" />
            <x-field name="linkedin_url" type="url" :label="'LinkedIn'" id="tmLinkedin" />
            <input type="file" name="photo" accept="image/*" class="input">
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
