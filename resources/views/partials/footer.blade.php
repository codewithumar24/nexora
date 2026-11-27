<footer style="background:var(--surface);border-top:1px solid var(--rule);margin-top:clamp(40px,6vw,72px)">
    <div class="shell section--tight">
        <div class="grid footer-grid" style="gap:40px">
            <div class="stack">
                <a href="{{ route('home') }}" class="wordmark">
                    <span class="wordmark-mark">@include('partials.mark')</span>{{ config('nexora.brand.name') }}
                </a>
                <p class="muted" style="max-width:36ch">{{ setting('site_description', config('nexora.brand.tagline')) }}</p>

                <form method="POST" action="{{ route('subscribe') }}" class="stack-s" data-pending style="max-width:320px">
                    @csrf
                    <input type="hidden" name="source" value="footer">
                    <label class="label" for="footerEmail">{{ __('marketing.newsletter_label') }}</label>
                    <div class="row-tight">
                        <input id="footerEmail" class="input" type="email" name="email" required
                               placeholder="{{ __('marketing.newsletter_placeholder') }}" autocomplete="email">
                        <button class="btn btn-primary" type="submit" data-pending="{{ __('common.sending') }}">{{ __('marketing.newsletter_cta') }}</button>
                    </div>
                    <p class="hint">{{ __('marketing.newsletter_hint') }}</p>
                </form>
            </div>

            @php
                $columns = [
                    'nav.product' => [
                        ['features', __('nav.overview')],
                        ['integrations', __('nav.integrations')],
                        ['pricing', __('nav.pricing')],
                    ],
                    'nav.solutions' => [
                        ['solutions', __('nav.by_industry')],
                        ['blog', __('nav.insights')],
                    ],
                    'nav.company' => [
                        ['about', __('nav.about')],
                        ['careers', __('nav.careers')],
                        ['contact', __('nav.contact')],
                    ],
                ];
            @endphp

            @foreach ($columns as $heading => $links)
                <nav class="stack-s" aria-label="{{ __($heading) }}">
                    <h3 class="t-small" style="font-family:inherit;font-weight:700;color:var(--ink)">{{ __($heading) }}</h3>
                    @foreach ($links as [$route, $label])
                        <a href="{{ route($route) }}" class="muted footer-link">{{ $label }}</a>
                    @endforeach
                </nav>
            @endforeach

            <nav class="stack-s" aria-label="{{ __('nav.legal') }}">
                <h3 class="t-small" style="font-family:inherit;font-weight:700;color:var(--ink)">{{ __('nav.legal') }}</h3>
                @forelse ($footerPages ?? [] as $page)
                    <a href="{{ route('page', $page->slug) }}" class="muted footer-link">{{ $page->title }}</a>
                @empty
                    <span class="t-small faint">{{ __('common.coming_soon') }}</span>
                @endforelse
            </nav>
        </div>

        <hr class="rule" style="margin-block:32px">

        <div class="spread">
            <p class="t-small muted">
                &copy; {{ date('Y') }} {{ config('nexora.brand.name') }}. {{ __('common.rights') }}
                &nbsp;·&nbsp; {{ config('nexora.brand.address') }}
            </p>

            <div class="row-tight">
                <form method="GET" action="{{ url()->current() }}" class="row-tight">
                    <label class="visually-hidden" for="localePicker">{{ __('common.language') }}</label>
                    <select id="localePicker" class="select t-small" style="width:auto;padding-block:7px"
                            onchange="window.location='{{ url('language') }}/'+this.value">
                        @foreach ($locales ?? config('nexora.locales', []) as $code => $meta)
                            <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $meta['native'] }}</option>
                        @endforeach
                    </select>

                    <label class="visually-hidden" for="currencyPicker">{{ __('common.currency') }}</label>
                    <select id="currencyPicker" class="select t-small" style="width:auto;padding-block:7px"
                            onchange="window.location='{{ url('currency') }}/'+this.value">
                        @foreach ($currencies ?? config('nexora.currencies', []) as $code => $meta)
                            <option value="{{ $code }}" @selected(session('currency', config('nexora.billing.default_currency')) === $code)>
                                {{ $code }} {{ $meta['symbol'] }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    </div>
</footer>

@push('styles')
<style>
    .footer-grid { grid-template-columns: minmax(0, 1.5fr) repeat(4, minmax(0, 1fr)); }
    @media (max-width: 1000px) { .footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .footer-grid > :first-child { grid-column: 1 / -1; } }
    .footer-link { transition: color var(--fast) var(--ease); width: fit-content; }
    .footer-link:hover { color: var(--brand); }
</style>
@endpush
