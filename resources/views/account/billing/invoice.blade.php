@extends('layouts.app')
@section('title', $invoice->number)

@section('page_head')
    <div class="stack-s">
        <nav class="crumbs"><a href="{{ route('account.billing.index') }}">{{ __('nav.billing') }}</a><span aria-hidden="true">/</span></nav>
        <h1 class="t-2 num">{{ $invoice->number }}</h1>
        <div class="row-tight">
            <x-status :status="$invoice->isOverdue() ? 'overdue' : $invoice->status" />
            <span class="t-micro faint">{{ __('billing.issued_on', ['date' => $invoice->issued_on->translatedFormat('j F Y')]) }}</span>
        </div>
    </div>
    <a href="{{ route('account.billing.invoice.download', $invoice) }}" class="btn btn-primary">{{ __('common.download') }}</a>
@endsection

@section('content')
@include('account.billing.invoice-body', ['invoice' => $invoice])
@endsection
