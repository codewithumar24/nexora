@extends('layouts.app')
@section('title', $invoice->number)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('admin.billing.invoices') }}">{{ __('nav.invoices') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2 num">{{ $invoice->number }}</h1>
        <x-status :status="$invoice->isOverdue() ? 'overdue' : $invoice->status" />
    </div>

    @permission('billing.manage')
    <div class="row-tight">
        @if ($invoice->status === 'open')
            <form method="POST" action="{{ route('admin.billing.invoices.paid', $invoice) }}" class="row-tight">
                @csrf
                <input class="input" name="reference" placeholder="{{ __('admin.payment_reference') }}" style="width:180px">
                <button class="btn btn-primary">{{ __('admin.mark_paid') }}</button>
            </form>
        @endif
        @permission('billing.refund')
            @if ($invoice->status === 'paid')
                <button class="btn btn-danger" data-modal-open="refundModal">{{ __('admin.refund') }}</button>
            @endif
        @endpermission
    </div>
    @endpermission
@endsection

@section('content')
@include('account.billing.invoice-body', ['invoice' => $invoice])

@if ($invoice->transactions->isNotEmpty())
<section class="panel" style="max-width:840px;margin-top:24px">
    <header class="panel-head"><h2 class="t-4">{{ __('admin.transactions') }}</h2></header>
    <div class="table-wrap">
        <table class="table table-compact">
            <thead><tr><th>{{ __('admin.type') }}</th><th class="num-cell">{{ __('billing.amount') }}</th><th>{{ __('admin.gateway') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.processed') }}</th></tr></thead>
            <tbody>
                @foreach ($invoice->transactions as $transaction)
                    <tr>
                        <td class="t-micro">{{ __('admin.txn_'.$transaction->type) }}</td>
                        <td class="num-cell">{{ currency_format((float) $transaction->amount, $transaction->currency) }}</td>
                        <td class="t-micro">{{ $transaction->gateway }}</td>
                        <td><x-status :status="$transaction->status === 'succeeded' ? 'paid' : $transaction->status" /></td>
                        <td class="t-micro">{{ $transaction->processed_at?->translatedFormat('j M Y, H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

<div class="overlay" id="refundModal" role="dialog" aria-modal="true" aria-labelledby="refundTitle">
    <form method="POST" action="{{ route('admin.billing.invoices.refund', $invoice) }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="refundTitle">{{ __('admin.refund_title') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="amount" type="number" step="0.01" :label="__('billing.amount')" :value="$invoice->amount_paid"
                     id="refundAmount" :hint="__('admin.refund_amount_hint')" />
            <x-field name="reason" :label="__('admin.refund_reason')" id="refundReason" />
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-danger">{{ __('admin.issue_refund') }}</button>
        </div>
    </form>
</div>
@endsection
