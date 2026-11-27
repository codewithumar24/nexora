@extends('layouts.app')
@section('title', __('nav.coupons'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.coupons_headline') }}</h1>
        <p class="muted t-small">{{ __('admin.coupons_subheadline') }}</p>
    </div>
    @permission('billing.manage')<button class="btn btn-primary" data-modal-open="couponModal">{{ __('admin.new_coupon') }}</button>@endpermission
@endsection

@section('content')
<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>{{ __('admin.code') }}</th><th>{{ __('admin.discount') }}</th><th class="num-cell">{{ __('admin.redemptions') }}</th>
                    <th>{{ __('admin.valid_until') }}</th><th>{{ __('common.status') }}</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($coupons as $coupon)
                    <tr>
                        <td>
                            <code class="t-small" style="font-weight:700">{{ $coupon->code }}</code>
                            <div class="t-micro faint">{{ $coupon->description }}</div>
                        </td>
                        <td class="t-small">{{ $coupon->type === 'percent' ? $coupon->value.'%' : currency_format((float) $coupon->value) }}</td>
                        <td class="num-cell t-small">{{ $coupon->redemption_count }}{{ $coupon->max_redemptions ? ' / '.$coupon->max_redemptions : '' }}</td>
                        <td class="t-micro">{{ $coupon->expires_at?->translatedFormat('j M Y') ?? __('admin.no_expiry') }}</td>
                        <td><x-status :status="$coupon->isRedeemable() ? 'active' : 'expired'" /></td>
                        <td class="num-cell">
                            @permission('billing.manage')
                            <div class="row-tight" style="justify-content:flex-end">
                                <form method="POST" action="{{ route('admin.billing.coupons.toggle', $coupon) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-quiet btn-sm">{{ $coupon->is_active ? __('common.pause') : __('common.resume') }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.billing.coupons.destroy', $coupon) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.coupon_delete_confirm') }}">{{ __('common.delete') }}</button>
                                </form>
                            </div>
                            @endpermission
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty :title="__('admin.no_coupons_title')" :body="__('admin.no_coupons_body')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="overlay" id="couponModal" role="dialog" aria-modal="true" aria-labelledby="couponTitle">
    <form method="POST" action="{{ route('admin.billing.coupons.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="couponTitle">{{ __('admin.new_coupon') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="code" :label="__('admin.code')" required id="couponCode" :placeholder="'LAUNCH25'" style="text-transform:uppercase" />
            <x-field name="description" :label="__('common.description')" id="couponDescription" />
            <div class="grid grid-2" style="gap:12px">
                <x-field name="type" :label="__('admin.discount_type')" required id="couponType"
                         :options="['percent' => __('admin.percent_off'), 'fixed' => __('admin.fixed_off')]" />
                <x-field name="value" type="number" step="0.01" :label="__('admin.discount_value')" required id="couponValue" />
            </div>
            <div class="grid grid-2" style="gap:12px">
                <x-field name="max_redemptions" type="number" :label="__('admin.max_redemptions')" id="couponMax" :hint="__('admin.blank_unlimited')" />
                <x-field name="duration_months" type="number" :label="__('admin.duration_months')" id="couponDuration" />
            </div>
            <div class="grid grid-2" style="gap:12px">
                <x-field name="starts_at" type="date" :label="__('admin.starts')" id="couponStart" />
                <x-field name="expires_at" type="date" :label="__('admin.expires')" id="couponEnd" />
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
