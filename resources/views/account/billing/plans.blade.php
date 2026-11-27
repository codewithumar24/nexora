@extends('layouts.app')
@section('title', __('billing.change_plan'))

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('account.billing.index') }}">{{ __('nav.billing') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2">{{ __('billing.plans_headline') }}</h1>
        <p class="muted t-small">{{ __('billing.plans_subheadline') }}</p>
    </div>

    <div class="segmented" data-pricing-toggle role="group" aria-label="{{ __('pricing.billing_interval') }}">
        <button type="button" data-interval="monthly" aria-pressed="{{ $interval === 'monthly' ? 'true' : 'false' }}">{{ __('pricing.monthly') }}</button>
        <button type="button" data-interval="yearly"  aria-pressed="{{ $interval === 'yearly' ? 'true' : 'false' }}">{{ __('pricing.yearly') }}</button>
    </div>
@endsection

@section('content')
@include('marketing.partials.plan-grid', ['plans' => $plans, 'interval' => $interval, 'current' => $subscription])

<p class="t-small muted" style="margin-top:20px">{{ __('billing.proration_notice') }}</p>
@endsection
