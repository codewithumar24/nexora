@extends('layouts.marketing')
@section('title', __('contact.title') . ' — ' . config('nexora.brand.name'))
@section('description', __('contact.description'))

@section('content')
<x-marketing.page-header :eyebrow="__('contact.eyebrow')" :title="__('contact.headline')" :body="__('contact.subheadline')" />

<section class="section">
    <div class="shell grid grid-sidebar" style="align-items:start;gap:48px">
        <div class="panel">
            <div class="panel-head"><h2 class="t-4">{{ __('contact.form_title') }}</h2></div>

            <form method="POST" action="{{ route('contact.store') }}" class="panel-body stack" data-pending>
                @csrf

                {{-- Honeypot: bots fill it, people never see it --}}
                <div class="visually-hidden" aria-hidden="true">
                    <label for="website">{{ __('contact.leave_blank') }}</label>
                    <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid grid-2" style="gap:16px">
                    <x-field name="name" :label="__('contact.field_name')" required autocomplete="name" />
                    <x-field name="email" type="email" :label="__('contact.field_email')" required autocomplete="email" />
                </div>

                <div class="grid grid-2" style="gap:16px">
                    <x-field name="company" :label="__('contact.field_company')" autocomplete="organization" />
                    <x-field name="phone" type="tel" :label="__('contact.field_phone')" autocomplete="tel" />
                </div>

                <div class="grid grid-2" style="gap:16px">
                    <x-field
                        name="country_code"
                        :label="__('contact.field_country')"
                        :options="$countries->pluck('name', 'code')->all()"
                        :placeholder="__('contact.select_country')" />

                    <x-field
                        name="interest"
                        :label="__('contact.field_interest')"
                        :options="[
                            'demo' => __('contact.interest_demo'),
                            'pricing' => __('contact.interest_pricing'),
                            'partnership' => __('contact.interest_partnership'),
                            'support' => __('contact.interest_support'),
                            'press' => __('contact.interest_press'),
                            'other' => __('contact.interest_other'),
                        ]"
                        :placeholder="__('contact.select_interest')" />
                </div>

                <x-field name="subject" :label="__('contact.field_subject')" required />

                <x-field
                    name="message"
                    type="textarea"
                    :label="__('contact.field_message')"
                    :hint="__('contact.message_hint')"
                    required
                    id="contactMessage"
                    maxlength="4000" />
                <p class="hint" data-counter-for="contactMessage" style="text-align:end"></p>

                <button type="submit" class="btn btn-primary" data-pending="{{ __('common.sending') }}">
                    {{ __('contact.submit') }}
                </button>

                <p class="hint">{{ __('contact.response_time') }}</p>
            </form>
        </div>

        <aside class="stack">
            <div class="panel panel-pad stack-s">
                <h3 class="t-4">{{ __('contact.direct_title') }}</h3>
                <div class="stat-row"><dt>{{ __('contact.sales') }}</dt><dd><a href="mailto:{{ config('nexora.brand.sales') }}">{{ config('nexora.brand.sales') }}</a></dd></div>
                <div class="stat-row"><dt>{{ __('contact.support') }}</dt><dd><a href="mailto:{{ config('nexora.brand.support') }}">{{ config('nexora.brand.support') }}</a></dd></div>
                <div class="stat-row"><dt>{{ __('contact.phone') }}</dt><dd>{{ config('nexora.brand.phone') }}</dd></div>
            </div>

            <div class="panel">
                <div class="panel-head"><h3 class="t-4">{{ __('contact.offices_title') }}</h3></div>
                <div class="panel-body stack-s">
                    @foreach ($offices as $office)
                        <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                            <div>
                                <div class="t-small" style="font-weight:600">{{ $office['city'] }}</div>
                                <div class="t-micro faint">{{ $office['address'] }}</div>
                            </div>
                            <div style="text-align:end">
                                <div class="t-micro num">{{ now($office['tz'])->format('H:i') }}</div>
                                <div class="t-micro faint">{{ $office['region'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Demo request is a separate, shorter path --}}
            <div class="panel" id="demo">
                <div class="panel-head"><h3 class="t-4">{{ __('contact.demo_title') }}</h3></div>
                <form method="POST" action="{{ route('demo.store') }}" class="panel-body stack-s" data-pending>
                    @csrf
                    <x-field name="name" :label="__('contact.field_name')" required id="demoName" />
                    <x-field name="work_email" type="email" :label="__('contact.field_work_email')" required id="demoEmail" />
                    <x-field name="company" :label="__('contact.field_company')" required id="demoCompany" />
                    <x-field
                        name="company_size"
                        :label="__('contact.field_size')"
                        id="demoSize"
                        :options="['1-10' => '1–10', '11-50' => '11–50', '51-200' => '51–200', '201-1000' => '201–1,000', '1000+' => '1,000+']"
                        :placeholder="__('contact.select_size')" />
                    <button type="submit" class="btn btn-primary btn-block" data-pending="{{ __('common.sending') }}">
                        {{ __('contact.demo_submit') }}
                    </button>
                </form>
            </div>
        </aside>
    </div>
</section>
@endsection
