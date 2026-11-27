@extends('layouts.app')
@section('title', __('nav.plans'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.plans_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.plans_subheadline') }}</p>
    </div>
    @permission('billing.manage')
        <button class="btn btn-primary" data-modal-open="planModal">{{ __('admin.new_plan') }}</button>
    @endpermission
@endsection

@section('content')
<div class="grid grid-3">
    @foreach ($plans as $plan)
        <section class="panel">
            <header class="panel-head">
                <div>
                    <h2 class="t-4">{{ $plan->name }}</h2>
                    <div class="t-micro faint">{{ $plan->slug }}</div>
                </div>
                <x-status :status="$plan->is_active ? 'active' : 'draft'" />
            </header>

            <form method="POST" action="{{ route('admin.billing.plans.update', $plan) }}" class="panel-body stack-s">
                @csrf @method('PUT')
                <input type="hidden" name="slug" value="{{ $plan->slug }}">
                <input type="hidden" name="currency" value="{{ $plan->currency }}">

                <x-field name="name" :label="__('admin.plan_name')" :value="$plan->name" required :id="'name'.$plan->id" />
                <x-field name="headline" :label="__('admin.plan_headline')" :value="$plan->headline" :id="'headline'.$plan->id" />

                <div class="grid grid-2" style="gap:12px">
                    <x-field name="monthly_price" type="number" step="0.01" :label="__('pricing.monthly')" :value="$plan->monthly_price" required :id="'m'.$plan->id" />
                    <x-field name="yearly_price" type="number" step="0.01" :label="__('pricing.yearly')" :value="$plan->yearly_price" required :id="'y'.$plan->id" />
                </div>

                <div class="grid grid-2" style="gap:12px">
                    <x-field name="trial_days" type="number" :label="__('pricing.row_trial')" :value="$plan->trial_days" required :id="'t'.$plan->id" />
                    <x-field name="seat_limit" type="number" :label="__('pricing.row_seats')" :value="$plan->seat_limit" :id="'s'.$plan->id" :hint="__('admin.blank_unlimited')" />
                </div>

                <div class="grid grid-2" style="gap:12px">
                    <x-field name="data_source_limit" type="number" :label="__('pricing.row_sources')" :value="$plan->data_source_limit" :id="'ds'.$plan->id" />
                    <x-field name="report_limit" type="number" :label="__('pricing.row_reports')" :value="$plan->report_limit" :id="'r'.$plan->id" />
                </div>

                <div class="grid grid-2" style="gap:12px">
                    <x-field name="row_limit" type="number" :label="__('pricing.row_rows')" :value="$plan->row_limit" :id="'rl'.$plan->id" />
                    <x-field name="api_calls_limit" type="number" :label="__('pricing.row_api')" :value="$plan->api_calls_limit" :id="'api'.$plan->id" />
                </div>

                <div class="row-tight">
                    <label class="check"><input type="checkbox" name="is_popular" value="1" @checked($plan->is_popular)><span class="t-micro">{{ __('admin.mark_popular') }}</span></label>
                    <label class="check"><input type="checkbox" name="is_public" value="1" @checked($plan->is_public)><span class="t-micro">{{ __('admin.show_publicly') }}</span></label>
                    <label class="check"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active)><span class="t-micro">{{ __('status.active') }}</span></label>
                </div>

                <div class="spread" style="margin-top:8px">
                    <span class="t-micro faint">{{ trans_choice('admin.subscriber_count', $plan->subscriptions_count, ['count' => $plan->subscriptions_count]) }}</span>
                    @permission('billing.manage')
                        <button class="btn btn-primary btn-sm">{{ __('common.save') }}</button>
                    @endpermission
                </div>
            </form>
        </section>
    @endforeach
</div>

<div class="overlay" id="planModal" role="dialog" aria-modal="true" aria-labelledby="planTitle">
    <form method="POST" action="{{ route('admin.billing.plans.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="planTitle">{{ __('admin.new_plan') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="name" :label="__('admin.plan_name')" required id="newPlanName" />
            <x-field name="slug" :label="__('admin.plan_slug')" required id="newPlanSlug" />
            <x-field name="headline" :label="__('admin.plan_headline')" id="newPlanHeadline" />
            <div class="grid grid-2" style="gap:12px">
                <x-field name="monthly_price" type="number" step="0.01" :label="__('pricing.monthly')" required id="newPlanMonthly" value="0" />
                <x-field name="yearly_price" type="number" step="0.01" :label="__('pricing.yearly')" required id="newPlanYearly" value="0" />
            </div>
            <div class="grid grid-2" style="gap:12px">
                <x-field name="currency" :label="__('common.currency')" required id="newPlanCurrency"
                         :options="collect(config('nexora.currencies'))->map(fn ($c, $code) => $code)->all()" />
                <x-field name="trial_days" type="number" :label="__('pricing.row_trial')" required id="newPlanTrial" value="14" />
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
