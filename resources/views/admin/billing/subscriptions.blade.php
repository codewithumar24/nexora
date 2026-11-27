@extends('layouts.app')
@section('title', __('nav.subscriptions'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.subscriptions_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.subscriptions_subheadline') }}</p>
    </div>
@endsection

@section('content')
<div class="panel panel-pad" style="margin-bottom:16px">
    <form method="GET" class="row" style="gap:12px">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search_people') }}" style="flex:1" data-search-submit>
        <select class="select" name="status" style="width:auto" data-auto-submit>
            <option value="">{{ __('admin.all_statuses') }}</option>
            @foreach (['trialing', 'active', 'past_due', 'cancelled', 'expired'] as $option)
                <option value="{{ $option }}" @selected(request('status') === $option)>{{ __('status.'.$option) }}</option>
            @endforeach
        </select>
        <select class="select" name="plan" style="width:auto" data-auto-submit>
            <option value="">{{ __('admin.all_plans') }}</option>
            @foreach ($plans as $plan)<option value="{{ $plan->slug }}" @selected(request('plan') === $plan->slug)>{{ $plan->name }}</option>@endforeach
        </select>
    </form>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('admin.person') }}</th><th>{{ __('nav.plans') }}</th><th class="num-cell">{{ __('billing.amount') }}</th>
                    <th>{{ __('common.status') }}</th><th>{{ __('admin.renews') }}</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subscriptions as $subscription)
                    <tr>
                        <td>
                            <a href="{{ route('admin.users.show', $subscription->user) }}">
                                <div class="t-small" style="font-weight:600">{{ $subscription->user?->name }}</div>
                                <div class="t-micro faint">{{ $subscription->user?->email }}</div>
                            </a>
                        </td>
                        <td class="t-small">{{ $subscription->plan?->name }} <span class="t-micro faint">/ {{ __('billing.interval_'.$subscription->interval) }}</span></td>
                        <td class="num-cell">{{ currency_format((float) $subscription->amount, $subscription->currency) }}</td>
                        <td><x-status :status="$subscription->status" /></td>
                        <td class="t-micro">{{ $subscription->current_period_end?->translatedFormat('j M Y') ?? '—' }}</td>
                        <td class="num-cell">
                            @permission('billing.manage')
                            <div class="row-tight" style="justify-content:flex-end">
                                <form method="POST" action="{{ route('admin.billing.subscriptions.extend', $subscription) }}" class="row-tight">
                                    @csrf
                                    <input type="hidden" name="days" value="14">
                                    <button class="btn btn-quiet btn-sm">{{ __('admin.extend_14') }}</button>
                                </form>
                                @if ($subscription->isActive())
                                    <form method="POST" action="{{ route('admin.billing.subscriptions.cancel', $subscription) }}">
                                        @csrf
                                        <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.cancel_confirm') }}">{{ __('billing.cancel') }}</button>
                                    </form>
                                @endif
                            </div>
                            @endpermission
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty :title="__('admin.no_subscriptions')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($subscriptions->hasPages())<div class="panel-foot">{{ $subscriptions->links('partials.pagination') }}</div>@endif
</section>
@endsection
