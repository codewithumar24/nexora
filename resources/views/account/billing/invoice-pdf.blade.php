<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ locale_direction() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->number }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; color: #0E1621; margin: 40px; font-size: 13px; line-height: 1.55; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { text-align: left; background: #F3F6F9; padding: 9px 11px; font-size: 11px; color: #55616F; border-bottom: 1px solid #D3DAE2; }
        td { padding: 10px 11px; border-bottom: 1px solid #D3DAE2; }
        .right { text-align: right; }
        .totals { width: 300px; margin-left: auto; margin-top: 18px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .grand { border-top: 2px solid #0E1621; margin-top: 6px; padding-top: 8px; font-weight: 700; font-size: 16px; }
        .muted { color: #55616F; font-size: 11px; }
    </style>
</head>
<body>
    <h1>{{ config('nexora.brand.name') }}</h1>
    <p class="muted">{{ config('nexora.brand.address') }}</p>

    <hr style="border:0;border-top:1px solid #D3DAE2;margin:20px 0">

    <table style="margin:0">
        <tr style="border:0">
            <td style="border:0;padding-left:0">
                <div class="muted">{{ __('billing.billed_to') }}</div>
                <strong>{{ $invoice->user?->name }}</strong><br>
                {{ $invoice->user?->email }}
            </td>
            <td style="border:0;text-align:right;padding-right:0">
                <div class="muted">{{ __('billing.invoice') }}</div>
                <strong>{{ $invoice->number }}</strong><br>
                <span class="muted">{{ __('billing.issued') }}: {{ $invoice->issued_on->format('j M Y') }}</span><br>
                <span class="muted">{{ __('billing.due') }}: {{ $invoice->due_on?->format('j M Y') ?? '—' }}</span>
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>{{ __('billing.description') }}</th>
                <th class="right">{{ __('billing.quantity') }}</th>
                <th class="right">{{ __('billing.unit_price') }}</th>
                <th class="right">{{ __('billing.amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}@if ($item->period)<br><span class="muted">{{ $item->period }}</span>@endif</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ currency_format((float) $item->unit_price, $invoice->currency) }}</td>
                    <td class="right">{{ currency_format((float) $item->amount, $invoice->currency) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>{{ __('billing.subtotal') }}</span><span>{{ currency_format((float) $invoice->subtotal, $invoice->currency) }}</span></div>
        @if ((float) $invoice->discount_total > 0)
            <div><span>{{ __('billing.discount') }}</span><span>−{{ currency_format((float) $invoice->discount_total, $invoice->currency) }}</span></div>
        @endif
        @if ((float) $invoice->tax_total > 0)
            <div><span>{{ $invoice->tax_label }} ({{ $invoice->tax_rate }}%)</span><span>{{ currency_format((float) $invoice->tax_total, $invoice->currency) }}</span></div>
        @endif
        <div class="grand"><span>{{ __('billing.total') }}</span><span>{{ currency_format((float) $invoice->total, $invoice->currency) }}</span></div>
    </div>

    <p class="muted" style="margin-top:36px">{{ __('billing.pdf_footer', ['email' => config('nexora.brand.support')]) }}</p>
</body>
</html>
