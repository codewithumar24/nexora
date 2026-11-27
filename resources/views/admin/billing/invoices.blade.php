@extends('layouts.app')
@section('title', __('nav.invoices'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('admin.invoices_headline') }}</h1>
        <p class="muted t-small">
            {{ __('admin.invoices_totals', ['paid' => currency_format($totals['paid']), 'open' => currency_format($totals['open'])]) }}
        </p>
    </div>
    @permission('billing.export')
        <a href="{{ route('admin.billing.invoices.export', request()->query()) }}" class="btn btn-outline">{{ __('common.export') }}</a>
    @endpermission
@endsection

@section('content')
<div class="panel panel-pad" style="margin-bottom:16px">
    <form method="GET" class="row" style="gap:12px">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search_invoices') }}" style="flex:1" data-search-submit>
        <select class="select" name="status" style="width:auto" data-auto-submit>
            <option value="">{{ __('admin.all_statuses') }}</option>
            @foreach (['open', 'paid', 'void', 'refunded'] as $option)
                <option value="{{ $option }}" @selected(request('status') === $option)>{{ __('status.'.$option, [], null) ?: ucfirst($option) }}</option>
            @endforeach
        </select>
        <label class="check"><input type="checkbox" name="overdue" value="1" @checked(request('overdue')) data-auto-submit><span class="t-small">{{ __('admin.overdue_only') }}</span></label>
    </form>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>{{ __('billing.invoice') }}</th><th>{{ __('admin.person') }}</th><th>{{ __('billing.issued') }}</th>
                    <th>{{ __('billing.due') }}</th><th class="num-cell">{{ __('billing.total') }}</th><th>{{ __('common.status') }}</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td><a href="{{ route('admin.billing.invoices.show', $invoice) }}" class="num t-small" style="font-weight:600">{{ $invoice->number }}</a></td>
                        <td class="t-micro">{{ $invoice->user?->name }}</td>
                        <td class="t-micro">{{ $invoice->issued_on->translatedFormat('j M Y') }}</td>
                        <td class="t-micro">{{ $invoice->due_on?->translatedFormat('j M Y') ?? '—' }}</td>
                        <td class="num-cell">{{ currency_format((float) $invoice->total, $invoice->currency) }}</td>
                        <td><x-status :status="$invoice->isOverdue() ? 'overdue' : $invoice->status" /></td>
                        <td class="num-cell">
                            @permission('billing.manage')
                                @if ($invoice->status === 'open')
                                    <form method="POST" action="{{ route('admin.billing.invoices.paid', $invoice) }}">
                                        @csrf
                                        <input type="hidden" name="gateway" value="manual">
                                        <button class="btn btn-outline btn-sm">{{ __('admin.mark_paid') }}</button>
                                    </form>
                                @endif
                            @endpermission
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($invoices->hasPages())<div class="panel-foot">{{ $invoices->links('partials.pagination') }}</div>@endif
</section>
@endsection
