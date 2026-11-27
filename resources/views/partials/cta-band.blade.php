<section class="section--tight">
    <div class="shell">
        <div class="cta-band">
            <div class="spread" style="gap:28px;align-items:center">
                <div class="stack-s" style="max-width:56ch">
                    <h2 class="t-1">{{ __('marketing.close_headline') }}</h2>
                    <p style="font-size:1.125rem;margin:0">{{ __('marketing.close_body') }}</p>
                </div>
                <div class="row">
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                        {{ __('marketing.hero_cta_primary') }}
                        <svg class="arrow" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    <a href="{{ route('contact') }}#demo" class="btn btn-outline btn-lg">{{ __('marketing.hero_cta_secondary') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
