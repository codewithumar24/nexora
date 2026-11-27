@extends('layouts.app')
@section('title', __('nav.jobs'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.jobs_headline') }}</h1>
    @permission('content.manage')<button class="btn btn-primary" data-modal-open="jobModal">{{ __('admin.new_job') }}</button>@endpermission
@endsection

@section('content')
<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.role') }}</th><th>{{ __('admin.department') }}</th><th>{{ __('admin.location') }}</th><th>{{ __('common.status') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($openings as $opening)
                    <tr>
                        <td><div class="t-small" style="font-weight:600">{{ $opening->title }}</div><div class="t-micro faint">{{ $opening->salary_range }}</div></td>
                        <td class="t-micro">{{ $opening->department }}</td>
                        <td class="t-micro">{{ $opening->location }} · {{ $opening->employment_type }}</td>
                        <td><x-status :status="$opening->is_open ? 'active' : 'expired'" /></td>
                        <td class="num-cell">
                            @permission('content.manage')
                                <form method="POST" action="{{ route('admin.content.jobs.destroy', $opening) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.job_delete_confirm') }}">{{ __('common.delete') }}</button>
                                </form>
                            @endpermission
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty :title="__('admin.no_jobs')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="overlay" id="jobModal" role="dialog" aria-modal="true" aria-labelledby="jobTitle">
    <form method="POST" action="{{ route('admin.content.jobs.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="jobTitle">{{ __('admin.new_job') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="title" :label="__('admin.job_title_field')" required id="jTitle" />
            <div class="grid grid-2" style="gap:12px">
                <x-field name="department" :label="__('admin.department')" required id="jDept" />
                <x-field name="location" :label="__('admin.location')" required id="jLocation" />
            </div>
            <div class="grid grid-2" style="gap:12px">
                <x-field name="employment_type" :label="__('admin.employment_type')" required id="jType"
                         :options="['Full-time' => __('admin.full_time'), 'Part-time' => __('admin.part_time'), 'Contract' => __('admin.contract')]" />
                <x-field name="salary_range" :label="__('admin.salary_range')" id="jSalary" />
            </div>
            <x-field name="summary" type="textarea" :label="__('admin.summary')" required rows="2" maxlength="600" id="jSummary" />
            <x-field name="description" type="textarea" :label="__('admin.full_description')" required rows="8" id="jDescription" />
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
