@props(['plans', 'interval' => 'monthly', 'compact' => false, 'current' => null])

<div class="grid grid-{{ $plans->count() > 3 ? '4' : '3' }}">
    @foreach ($plans as $plan)
        @php $isCurrent = $current && $current->plan_id === $plan->id; @endphp

        <article class="panel stack-s plan-card {{ $plan->is_popular ? 'is-popular' : '' }}">
            <div class="panel-pad stack-s">
                <div class="row-tight spread">
                    <h3 class="t-3">{{ $plan->name }}</h3>
                    @if ($plan->is_popular)<span class="badge badge-brand">{{ __('pricing.most_chosen') }}</span>@endif
                    @if ($isCurrent)<span class="badge badge-positive">{{ __('pricing.your_plan') }}</span>@endif
                </div>

                @if ($plan->headline)
                    <p class="t-small muted">{{ $plan->headline }}</p>
                @endif

                <div class="row-tight" style="align-items:baseline;margin-block:8px">
                    <span class="display num" style="font-size:2.6rem;letter-spacing:-.04em"
                          data-price-monthly
                          data-price-monthly="{{ $plan->monthly_price }}"
                          data-price-yearly="{{ $plan->monthlyEquivalent() }}"
                          data-currency="{{ config('nexora.currencies.'.$plan->currency.'.symbol', '$') }}">
                        {{ currency_format($plan->priceFor($interval === 'yearly' ? 'yearly' : 'monthly') / ($interval === 'yearly' ? 12 : 1), $plan->currency) }}
                    </span>
                    <span class="t-small muted"
                          data-interval-label
                          data-label-monthly="{{ __('pricing.per_month') }}"
                          data-label-yearly="{{ __('pricing.per_month_billed_yearly') }}">
                        {{ $interval === 'yearly' ? __('pricing.per_month_billed_yearly') : __('pricing.per_month') }}
                    </span>
                </div>

                @if ($plan->yearlySavingPercent() > 0)
                    <p class="t-micro" style="color:var(--positive);font-weight:600" data-save-badge @if($interval !== 'yearly') hidden @endif>
                        {{ __('pricing.save_percent', ['percent' => $plan->yearlySavingPercent()]) }}
                    </p>
                @endif

                <form method="POST" action="{{ auth()->check() ? route('account.billing.subscribe') : route('register') }}"
                      @if (! auth()->check()) method="GET" @endif>
                    @if (auth()->check()) @csrf @endif
                    <input type="hidden" name="plan" value="{{ $plan->slug }}">
                    <input type="hidden" name="interval" value="{{ $interval }}">
                    <button type="submit" class="btn {{ $plan->is_popular ? 'btn-primary' : 'btn-outline' }} btn-lg btn-block"
                            @disabled($isCurrent)>
                        {{ $isCurrent ? __('pricing.current_plan') : ($plan->isFree() ? __('pricing.start_free') : __('pricing.choose_plan', ['plan' => $plan->name])) }}
                    </button>
                </form>
            </div>

            <hr class="rule">

            <ul class="panel-pad stack-s" style="list-style:none;margin:0;padding-top:14px">
                @foreach ($plan->features->take($compact ? 5 : 20) as $feature)
                    <li class="row-tight" style="align-items:flex-start">
                        @if ($feature->included)
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--positive)" stroke-width="2.6"
                                 stroke-linecap="round" style="margin-top:4px;flex:none" aria-hidden="true"><path d="M4 12.5l5 5L20 6.5"/></svg>
                        @else
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--ink-faint)" stroke-width="2.2"
                                 stroke-linecap="round" style="margin-top:4px;flex:none" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        @endif
                        <span class="{{ $feature->included ? '' : 'faint' }}">
                            {{ $feature->label }}@if ($feature->value) <b>{{ $feature->value }}</b>@endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </article>
    @endforeach
</div>

@once
@push('styles')
<style>
    .plan-card { position: relative; transition: transform var(--slow) var(--ease), box-shadow var(--slow) var(--ease); }
    .plan-card:hover { transform: translateY(-4px); box-shadow: var(--lift-2); }
    .plan-card.is-popular { border: 2px solid transparent; background: linear-gradient(#fff, #fff) padding-box, var(--horizon) border-box; box-shadow: var(--lift-3); }
    @media (min-width: 1101px) { .plan-card.is-popular { transform: translateY(-10px); } .plan-card.is-popular:hover { transform: translateY(-14px); } }
</style>
@endpush
@endonce
