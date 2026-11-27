@extends('layouts.marketing')

@section('title', __('pricing.title') . ' — ' . config('nexora.brand.name'))
@section('description', __('pricing.description'))

@section('content')

<x-marketing.page-header
    :eyebrow="__('pricing.eyebrow')"
    :title="__('pricing.headline')"
    :body="__('pricing.subheadline')" />

<section class="section">
    <div class="shell">
        <div class="row" style="justify-content:center;margin-bottom:32px">
            <div class="segmented" data-pricing-toggle role="group" aria-label="{{ __('pricing.billing_interval') }}">
                <button type="button" data-interval="monthly" aria-pressed="{{ $interval === 'monthly' ? 'true' : 'false' }}">{{ __('pricing.monthly') }}</button>
                <button type="button" data-interval="yearly"  aria-pressed="{{ $interval === 'yearly' ? 'true' : 'false' }}">{{ __('pricing.yearly') }}</button>
            </div>
        </div>

        @include('marketing.partials.plan-grid', [
            'plans' => $plans,
            'interval' => $interval,
            'current' => auth()->user()?->activeSubscription(),
        ])
    </div>
</section>

{{-- Full comparison, so nobody has to guess what a tier includes --}}
<section class="section section--paper">
    <div class="shell">
        <h2 class="t-2" style="margin-bottom:24px">{{ __('pricing.compare_headline') }}</h2>

        @php
            $rows = [
                ['label' => __('pricing.row_seats'),   'get' => fn ($p) => $p->seat_limit ? number_format($p->seat_limit) : __('pricing.unlimited')],
                ['label' => __('pricing.row_sources'), 'get' => fn ($p) => $p->data_source_limit ? number_format($p->data_source_limit) : __('pricing.unlimited')],
                ['label' => __('pricing.row_rows'),    'get' => fn ($p) => $p->row_limit ? compact_number($p->row_limit) : __('pricing.unlimited')],
                ['label' => __('pricing.row_reports'), 'get' => fn ($p) => $p->report_limit ? number_format($p->report_limit).__('pricing.per_month_short') : __('pricing.unlimited')],
                ['label' => __('pricing.row_api'),     'get' => fn ($p) => $p->api_calls_limit ? compact_number($p->api_calls_limit).__('pricing.per_month_short') : __('pricing.unlimited')],
                ['label' => __('pricing.row_trial'),   'get' => fn ($p) => $p->trial_days ? __('pricing.days', ['count' => $p->trial_days]) : '—'],
            ];
        @endphp

        <div class="panel table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('pricing.feature') }}</th>
                        @foreach ($plans as $plan)
                            <th scope="col" class="num-cell">{{ $plan->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" style="font-weight:500;background:none">{{ $row['label'] }}</th>
                            @foreach ($plans as $plan)
                                <td class="num-cell">{{ ($row['get'])($plan) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

@if ($faqs->isNotEmpty())
<section class="section">
    <div class="shell grid grid-2" style="gap:56px;align-items:start">
        <div class="stack">
            <h2 class="t-2">{{ __('pricing.faq_headline') }}</h2>
            <p class="lede">{{ __('pricing.faq_body') }}</p>
            <a href="{{ route('contact') }}" class="btn btn-outline" style="justify-self:start">{{ __('pricing.talk_to_sales') }}</a>
        </div>

        <div data-accordion-single>
            @foreach ($faqs as $faq)
                <div class="accordion-item">
                    <button class="accordion-trigger" aria-expanded="false" aria-controls="pfaq-{{ $faq->id }}">
                        {{ $faq->question }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    </button>
                    <div class="accordion-panel" id="pfaq-{{ $faq->id }}"><div>{{ $faq->answer }}</div></div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection
