<div class="panel" style="max-width:840px">
    <div class="panel-body">
        <div class="spread" style="align-items:flex-start;margin-bottom:28px">
            <div>
                <div class="wordmark" style="margin-bottom:12px">
                    <span class="wordmark-mark">@include('partials.mark')</span>{{ config('nexora.brand.name') }}
                </div>
                <p class="t-micro faint" style="white-space:pre-line">{{ config('nexora.brand.address') }}</p>
            </div>

            <div style="text-align:end">
                <div class="t-micro faint">{{ __('billing.invoice') }}</div>
                <div class="display num" style="font-size:1.25rem">{{ $invoice->number }}</div>
                <div class="t-micro faint" style="margin-top:8px">{{ __('billing.due') }}</div>
                <div class="t-small num">{{ $invoice->due_on?->translatedFormat('j M Y') ?? '—' }}</div>
            </div>
        </div>

        <div class="grid grid-2" style="margin-bottom:28px">
            <div>
                <div class="t-micro faint">{{ __('billing.billed_to') }}</div>
                <div class="t-small" style="font-weight:600">{{ $invoice->user?->name }}</div>
                <div class="t-small muted">{{ $invoice->user?->email }}</div>
                @if ($invoice->billing_address)
                    <div class="t-micro faint" style="white-space:pre-line;margin-top:6px">{{ $invoice->billing_address }}</div>
                @endif
            </div>

            @if ($invoice->paid_at)
                <div style="text-align:end">
                    <div class="t-micro faint">{{ __('billing.paid_on') }}</div>
                    <div class="t-small num">{{ $invoice->paid_at->translatedFormat('j M Y') }}</div>
                </div>
            @endif
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('billing.description') }}</th>
                        <th class="num-cell">{{ __('billing.quantity') }}</th>
                        <th class="num-cell">{{ __('billing.unit_price') }}</th>
                        <th class="num-cell">{{ __('billing.amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td>
                                <div class="t-small">{{ $item->description }}</div>
                                @if ($item->period)<div class="t-micro faint">{{ $item->period }}</div>@endif
                            </td>
                            <td class="num-cell">{{ $item->quantity }}</td>
                            <td class="num-cell">{{ currency_format((float) $item->unit_price, $invoice->currency) }}</td>
                            <td class="num-cell">{{ currency_format((float) $item->amount, $invoice->currency) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:20px;margin-inline-start:auto;max-width:320px">
            <dl class="stack-s">
                <div class="spread"><dt class="t-small muted">{{ __('billing.subtotal') }}</dt><dd class="t-small num">{{ currency_format((float) $invoice->subtotal, $invoice->currency) }}</dd></div>
                @if ((float) $invoice->discount_total > 0)
                    <div class="spread"><dt class="t-small muted">{{ __('billing.discount') }}</dt><dd class="t-small num" style="color:var(--positive)">−{{ currency_format((float) $invoice->discount_total, $invoice->currency) }}</dd></div>
                @endif
                @if ((float) $invoice->tax_total > 0)
                    <div class="spread"><dt class="t-small muted">{{ $invoice->tax_label }} ({{ $invoice->tax_rate }}%)</dt><dd class="t-small num">{{ currency_format((float) $invoice->tax_total, $invoice->currency) }}</dd></div>
                @endif
                <hr class="rule">
                <div class="spread">
                    <dt class="t-4">{{ __('billing.total') }}</dt>
                    <dd class="display num" style="font-size:1.375rem">{{ currency_format((float) $invoice->total, $invoice->currency) }}</dd>
                </div>
            </dl>
        </div>

        @if ($invoice->notes)
            <p class="t-micro faint" style="margin-top:24px;white-space:pre-line">{{ $invoice->notes }}</p>
        @endif
    </div>
</div>
