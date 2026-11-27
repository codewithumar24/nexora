@extends('layouts.app')
@section('title', __('nav.billing'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('billing.headline') }}</h1>
        <p class="muted t-small">{{ __('billing.subheadline') }}</p>
    </div>
    <a href="{{ route('account.billing.plans') }}" class="btn btn-primary">{{ __('billing.change_plan') }}</a>
@endsection

@section('content')
<div class="grid grid-sidebar" style="align-items:start">
    <div class="stack">
        {{-- Current plan --}}
        <section class="panel">
            <header class="panel-head">
                <h2 class="t-4">{{ __('billing.current_plan') }}</h2>
                @if ($subscription)<x-status :status="$subscription->status" />@endif
            </header>

            <div class="panel-body">
                @if ($subscription)
                    <div class="spread">
                        <div class="stack-s">
                            <div class="display" style="font-size:1.75rem">{{ $subscription->plan->name }}</div>
                            <div class="t-small muted">
                                {{ currency_format((float) $subscription->amount, $subscription->currency) }}
                                / {{ __('billing.interval_'.$subscription->interval) }}
                                · {{ trans_choice('billing.seats', $subscription->seats, ['count' => $subscription->seats]) }}
                            </div>

                            @if ($subscription->onTrial())
                                <span class="badge badge-caution">{{ __('billing.trial_ends', ['date' => $subscription->trial_ends_at->translatedFormat('j M Y')]) }}</span>
                            @elseif ($subscription->cancel_at_period_end)
                                <span class="badge badge-signal">{{ __('billing.ends_on', ['date' => $subscription->ends_at?->translatedFormat('j M Y')]) }}</span>
                            @elseif ($subscription->current_period_end)
                                <span class="badge badge-positive">{{ __('billing.renews_on', ['date' => $subscription->current_period_end->translatedFormat('j M Y')]) }}</span>
                            @endif
                        </div>

                        <div class="row-tight">
                            @if ($subscription->cancel_at_period_end)
                                <form method="POST" action="{{ route('account.billing.resume') }}">
                                    @csrf
                                    <button class="btn btn-primary btn-sm">{{ __('billing.resume') }}</button>
                                </form>
                            @else
                                <button class="btn btn-quiet btn-sm" data-modal-open="cancelModal">{{ __('billing.cancel') }}</button>
                            @endif
                        </div>
                    </div>
                @else
                    <x-empty :title="__('billing.no_plan_title')" :body="__('billing.no_plan_body')">
                        <x-slot:action><a href="{{ route('account.billing.plans') }}" class="btn btn-primary btn-sm">{{ __('billing.see_plans') }}</a></x-slot:action>
                    </x-empty>
                @endif
            </div>
        </section>

        {{-- Invoices --}}
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ __('billing.invoices') }}</h2></header>

            @if ($invoices->isEmpty())
                <div class="panel-body"><p class="t-small muted">{{ __('billing.no_invoices') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('billing.invoice') }}</th>
                                <th>{{ __('billing.issued') }}</th>
                                <th class="num-cell">{{ __('billing.amount') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                <tr>
                                    <td class="num">{{ $invoice->number }}</td>
                                    <td class="t-micro">{{ $invoice->issued_on->translatedFormat('j M Y') }}</td>
                                    <td class="num-cell">{{ currency_format((float) $invoice->total, $invoice->currency) }}</td>
                                    <td><x-status :status="$invoice->isOverdue() ? 'overdue' : $invoice->status" /></td>
                                    <td class="num-cell">
                                        <a href="{{ route('account.billing.invoice', $invoice) }}" class="btn btn-quiet btn-sm">{{ __('common.view') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <aside class="stack">
        {{-- Usage against plan limits --}}
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ __('billing.usage') }}</h2></header>
            <div class="panel-body stack">
                @foreach ($usage as $key => $item)
                    @php
                        $limit = $item['limit'];
                        $used = $item['used'];
                        $percent = $limit ? min(100, round(($used / $limit) * 100)) : 0;
                        $state = $percent >= 100 ? 'is-over' : ($percent >= 80 ? 'is-near' : '');
                    @endphp
                    <div class="stack-s">
                        <div class="spread">
                            <span class="t-small">{{ __('billing.usage_'.$key) }}</span>
                            <span class="t-micro num faint">
                                {{ number_format($used) }} / {{ $limit ? number_format($limit) : __('pricing.unlimited') }}
                            </span>
                        </div>
                        <div class="meter {{ $state }}"><i style="width:{{ $limit ? $percent : 4 }}%"></i></div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Payment methods --}}
        <section class="panel">
            <header class="panel-head">
                <h2 class="t-4">{{ __('billing.payment_methods') }}</h2>
                <button class="btn btn-outline btn-sm" data-modal-open="cardModal">{{ __('common.add') }}</button>
            </header>
            <div class="panel-body stack-s">
                @forelse ($paymentMethods as $method)
                    <div class="spread" style="padding-block:8px;border-bottom:1px solid var(--rule)">
                        <div>
                            <div class="t-small num" style="font-weight:600">{{ $method->label }}</div>
                            <div class="t-micro faint">
                                {{ __('billing.expires', ['month' => str_pad($method->exp_month, 2, '0', STR_PAD_LEFT), 'year' => $method->exp_year]) }}
                                @if ($method->is_default) · <span style="color:var(--positive)">{{ __('billing.default') }}</span>@endif
                            </div>
                        </div>
                        <form method="POST" action="{{ route('account.billing.payment-methods.destroy', $method->id) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-quiet btn-sm" data-confirm="{{ __('billing.remove_card_confirm') }}">{{ __('common.remove') }}</button>
                        </form>
                    </div>
                @empty
                    <p class="t-small muted">{{ __('billing.no_cards') }}</p>
                @endforelse
            </div>
        </section>
    </aside>
</div>

<div class="overlay" id="cancelModal" role="dialog" aria-modal="true" aria-labelledby="cancelTitle">
    <form method="POST" action="{{ route('account.billing.cancel') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="cancelTitle">{{ __('billing.cancel_title') }}</h2></div>
        <div class="modal-body stack">
            <p class="t-small muted">{{ __('billing.cancel_body') }}</p>
            <x-field name="reason" type="textarea" :label="__('billing.cancel_reason')" rows="3" id="cancelReason"
                     :hint="__('billing.cancel_reason_hint')" />
            <label class="check"><input type="checkbox" name="immediate" value="1"><span>{{ __('billing.cancel_immediately') }}</span></label>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('billing.keep_plan') }}</button>
            <button type="submit" class="btn btn-danger">{{ __('billing.confirm_cancel') }}</button>
        </div>
    </form>
</div>

<div class="overlay" id="cardModal" role="dialog" aria-modal="true" aria-labelledby="cardTitle">
    <form method="POST" action="{{ route('account.billing.payment-methods.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="cardTitle">{{ __('billing.add_card') }}</h2></div>
        <div class="modal-body stack">
            <p class="hint">{{ __('billing.card_notice') }}</p>
            <x-field name="holder_name" :label="__('billing.card_holder')" required id="cardHolder" />
            <div class="grid grid-2" style="gap:16px">
                <x-field name="brand" :label="__('billing.card_brand')" required id="cardBrand"
                         :options="['visa' => 'Visa', 'mastercard' => 'Mastercard', 'amex' => 'American Express']" />
                <x-field name="last_four" :label="__('billing.card_last_four')" required id="cardLast" maxlength="4" inputmode="numeric" />
            </div>
            <div class="grid grid-2" style="gap:16px">
                <x-field name="exp_month" type="number" :label="__('billing.card_exp_month')" required id="cardMonth" min="1" max="12" />
                <x-field name="exp_year" type="number" :label="__('billing.card_exp_year')" required id="cardYear" :min="now()->year" />
            </div>
            <label class="check"><input type="checkbox" name="is_default" value="1" checked><span>{{ __('billing.make_default') }}</span></label>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('billing.save_card') }}</button>
        </div>
    </form>
</div>
@endsection
