@extends('layouts.app')
@section('title', __('nav.case_studies'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.case_studies_headline') }}</h1>
    @permission('content.manage')<button class="btn btn-primary" data-modal-open="studyModal">{{ __('admin.new_case_study') }}</button>@endpermission
@endsection

@section('content')
<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.company') }}</th><th>{{ __('admin.industry') }}</th><th>{{ __('admin.headline') }}</th><th>{{ __('common.status') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($studies as $study)
                    <tr>
                        <td><div class="t-small" style="font-weight:600">{{ $study->company }}</div><div class="t-micro faint">{{ $study->region }}</div></td>
                        <td><span class="badge">{{ $study->industry }}</span></td>
                        <td class="t-micro">{{ Str::limit($study->headline, 70) }}</td>
                        <td><x-status :status="$study->is_published ? 'published' : 'draft'" /></td>
                        <td class="num-cell">
                            <div class="row-tight" style="justify-content:flex-end">
                                <a href="{{ route('case-study', $study) }}" class="btn btn-quiet btn-sm" target="_blank" rel="noopener">{{ __('common.view') }}</a>
                                @permission('content.manage')
                                    <form method="POST" action="{{ route('admin.content.case-studies.destroy', $study) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.study_delete_confirm') }}">&times;</button>
                                    </form>
                                @endpermission
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty :title="__('admin.no_case_studies')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="overlay" id="studyModal" role="dialog" aria-modal="true" aria-labelledby="studyTitle">
    <form method="POST" action="{{ route('admin.content.case-studies.store') }}" enctype="multipart/form-data" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="studyTitle">{{ __('admin.new_case_study') }}</h2></div>
        <div class="modal-body stack">
            <div class="grid grid-2" style="gap:12px">
                <x-field name="company" :label="__('admin.company')" required id="csCompany" />
                <x-field name="industry" :label="__('admin.industry')" required id="csIndustry" />
            </div>
            <x-field name="region" :label="__('admin.region')" id="csRegion" />
            <x-field name="headline" :label="__('admin.headline')" required id="csHeadline" />
            <x-field name="challenge" type="textarea" :label="__('solutions.challenge')" required rows="3" id="csChallenge" />
            <x-field name="solution" type="textarea" :label="__('solutions.approach')" required rows="3" id="csSolution" />
            <x-field name="outcome" type="textarea" :label="__('solutions.outcome')" required rows="3" id="csOutcome" />

            <div class="field">
                <span class="label">{{ __('admin.headline_metrics') }}</span>
                @for ($i = 0; $i < 3; $i++)
                    <div class="row-tight" style="margin-bottom:6px">
                        <input class="input" name="metrics[{{ $i }}][value]" placeholder="{{ __('admin.metric_value_placeholder') }}">
                        <input class="input" name="metrics[{{ $i }}][label]" placeholder="{{ __('admin.metric_label_placeholder') }}">
                    </div>
                @endfor
            </div>

            <input type="file" name="cover" accept="image/*" class="input">
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
