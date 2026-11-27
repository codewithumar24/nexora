@extends('layouts.marketing')

@section('title', setting('site_name', 'NEXORA') . ' — ' . __('marketing.home_title'))
@section('description', __('marketing.home_description'))

@php
    $icon = fn (string $d, int $size = 22) => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
    $arrow = '<svg class="arrow" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
    $months = collect(range(11, 0))->map(fn ($i) => now()->subMonths($i)->translatedFormat('M'))->all();
    $nextMonths = collect(range(-2, 3))->map(fn ($i) => now()->addMonths($i)->translatedFormat('M'))->all();
@endphp

@section('content')

{{-- ============================================================ Hero
     The product's own output leads: a live brief with a chart that keeps
     receiving points, so the first thing a visitor sees is Nexora working. --}}
<section class="hero mesh canvas-grid">
    <span class="mesh-orb" aria-hidden="true"></span>

    <div class="shell hero-grid">
        <div class="stack" style="gap:26px">
            <span class="badge badge-brand enter enter-1" style="justify-self:start">
                <span class="dot dot-live" aria-hidden="true"></span>
                {{ __('marketing.hero_badge') }}
            </span>

            <h1 class="t-hero hero-title enter enter-1">
                <span class="line">{{ __('marketing.hero_line_1') }}</span>
                <span class="line-accent">{{ __('marketing.hero_line_2') }}</span>
            </h1>

            <p class="lede enter enter-2">{{ __('marketing.hero_body') }}</p>

            <div class="row enter enter-3">
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">{{ __('marketing.hero_cta_primary') }} {!! $arrow !!}</a>
                <a href="{{ route('contact') }}#demo" class="btn btn-outline btn-lg">
                    {!! $icon('<circle cx="12" cy="12" r="9"/><path d="M10 8.5l5 3.5-5 3.5z"/>', 18) !!}
                    {{ __('marketing.hero_cta_secondary') }}
                </a>
            </div>

            <div class="proof-row enter enter-4">
                <div class="avatar-stack">
                    @foreach ([['DW', '#3346D3,#7C5CFF'], ['MA', '#FF8A3D,#E4568F'], ['WT', '#12A594,#38A3E8'], ['JR', '#8B5CF6,#E4568F']] as [$initials, $grad])
                        <span class="avatar avatar-initials" style="background:linear-gradient(135deg,{{ $grad }})">{{ $initials }}</span>
                    @endforeach
                </div>
                <div>
                    <div style="color:var(--dawn);letter-spacing:2px" aria-hidden="true">★★★★★</div>
                    <div class="t-small muted">{{ __('marketing.hero_proof') }}</div>
                </div>
            </div>

            <p class="t-small faint enter enter-4" style="margin:0">{{ __('marketing.hero_reassurance', ['days' => config('nexora.billing.trial_days')]) }}</p>
        </div>

        <div class="hero-stage enter enter-2">
            <div class="float-chip chip-a">
                <span class="icon-badge is-signal" style="width:34px;height:34px;border-radius:10px">{!! $icon('<path d="M12 9v4M12 16.5v.5"/><path d="M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/>', 17) !!}</span>
                <div><strong>{{ __('marketing.chip_anomaly') }}</strong><div class="t-micro muted">{{ __('marketing.chip_anomaly_body') }}</div></div>
            </div>

            <div class="brief">
                <div class="brief-head">
                    <span class="row-tight" style="font-weight:600;color:var(--ink)">
                        <span class="dot dot-live" aria-hidden="true"></span>
                        {{ __('marketing.brief_label') }}
                    </span>
                    <span class="num">{{ now()->translatedFormat('j M, H:i') }}</span>
                </div>

                <div class="spread" style="padding:18px 20px 0">
                    <div>
                        <div class="t-micro muted">{{ __('marketing.live_revenue_today') }}</div>
                        <div class="display num" style="font-size:1.75rem;letter-spacing:-.03em" id="heroLiveValue" data-base="48260" data-prefix="$">$48,260</div>
                    </div>
                    <span class="live-pill"><span class="dot dot-live"></span>{{ __('marketing.live_label') }}</span>
                </div>

                <div class="brief-chart">
                    <canvas data-stream='{"target":"#heroLiveValue","data":[62,70,66,78,74,86,82,95,90,104,99,112,108,121,117,128,124,136]}' role="img" aria-label="{{ __('marketing.chart_revenue_title') }}"></canvas>
                </div>

                <div class="brief-body">
                    <p class="brief-line">
                        {{ __('marketing.brief_sentence_1_a') }}
                        <span class="brief-figure is-up">+12.4%</span>
                        {{ __('marketing.brief_sentence_1_b') }}
                        <b>{{ __('marketing.brief_channel') }}</b>{{ __('marketing.brief_sentence_1_c') }}
                    </p>
                    <p class="brief-line">
                        {{ __('marketing.brief_sentence_2_a') }}
                        <span class="brief-figure is-down">−2.1%</span>
                        {{ __('marketing.brief_sentence_2_b') }}
                    </p>
                </div>

                <div class="brief-evidence">
                    <div>
                        <div class="t-micro muted">{{ __('marketing.metric_revenue') }}</div>
                        <div class="display num" style="font-size:1.3rem" data-count-to="248420" data-count-prefix="$">$248,420</div>
                    </div>
                    <div>
                        <div class="t-micro muted">{{ __('marketing.metric_customers') }}</div>
                        <div class="display num" style="font-size:1.3rem" data-count-to="18492">18,492</div>
                    </div>
                    <div>
                        <div class="t-micro muted">{{ __('marketing.metric_retention') }}</div>
                        <div class="display num" style="font-size:1.3rem" data-count-to="91.6" data-count-decimals="1" data-count-suffix="%">91.6%</div>
                    </div>
                </div>
            </div>

            <div class="float-chip chip-b">
                <span class="icon-badge is-positive" style="width:34px;height:34px;border-radius:10px">{!! $icon('<path d="M5 12.5l4.5 4.5L19 7.5"/>', 17) !!}</span>
                <div><strong>{{ __('marketing.chip_brief') }}</strong><div class="t-micro muted">{{ __('marketing.chip_brief_body') }}</div></div>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================ Proof: scrolling names --}}
<section class="section--paper" style="padding-block:34px;border-block:1px solid var(--rule)">
    <div class="shell stack-s" style="gap:18px">
        <p class="t-small muted" style="text-align:center;margin:0">{{ __('marketing.trusted_by') }}</p>
        <div class="marquee" aria-hidden="true">
            <div class="marquee-track">
                @foreach (range(1, 2) as $pass)
                    @foreach (['Meridian Retail', 'Northgate Logistics', 'Kestrel Health', 'Voltari Energy', 'Sable & Finch', 'Arcadia Bank', 'Halcyon Foods', 'Orbital Freight'] as $company)
                        <span class="marquee-item">
                            <span class="avatar avatar-sm avatar-initials" style="border-radius:8px">{{ initials_of($company) }}</span>
                            {{ $company }}
                        </span>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ============================================================ Numbers --}}
<section class="section--tight">
    <div class="shell">
        <div class="stat-band">
            @foreach (range(1, 4) as $n)
                @php $value = __('marketing.stat_'.$n.'_value'); @endphp
                <div>
                    <strong class="num"
                            data-count-to="{{ $value }}"
                            data-count-decimals="{{ str_contains($value, '.') ? strlen(explode('.', $value)[1]) : 0 }}"
                            data-count-suffix="{{ __('marketing.stat_'.$n.'_suffix') }}">{{ $value }}{{ __('marketing.stat_'.$n.'_suffix') }}</strong>
                    <span>{{ __('marketing.stat_'.$n.'_label') }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================================================ How it works
     A genuine sequence, so numbered markers earn their place. --}}
<section class="section">
    <div class="shell">
        <div class="section-head is-center">
            <h2 class="t-1">{{ __('marketing.how_headline') }}</h2>
            <p class="lede">{{ __('marketing.how_body') }}</p>
        </div>

        <ol class="flow">
            @foreach ([
                [__('marketing.step_1_title'), __('marketing.step_1_body')],
                [__('marketing.step_2_title'), __('marketing.step_2_body')],
                [__('marketing.step_3_title'), __('marketing.step_3_body')],
            ] as $index => [$stepTitle, $stepBody])
                <li class="flow-step">
                    <span class="flow-num">{{ $index + 1 }}</span>
                    <h3 class="t-3">{{ $stepTitle }}</h3>
                    <p class="muted" style="margin:0">{{ $stepBody }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ============================================================ Interactive showcase --}}
<section class="section section--paper">
    <div class="shell">
        <div class="section-head">
            <h2 class="t-1">{{ __('marketing.showcase_headline') }}</h2>
            <p class="lede">{{ __('marketing.showcase_body') }}</p>
        </div>

        <div class="showcase" data-tabs-scope>
            <div class="showcase-bar">
                <span class="row-tight t-small muted">
                    <span class="dot dot-live" aria-hidden="true"></span>{{ __('marketing.showcase_workspace') }}
                </span>
                <div class="tabs" role="tablist" data-tabs style="border:0">
                    @foreach (['revenue', 'customers', 'channels', 'forecast'] as $i => $tabKey)
                        <button class="tab" role="tab" type="button" data-tab="{{ $tabKey }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                            {{ __('marketing.showcase_tab_'.$tabKey) }}
                        </button>
                    @endforeach
                </div>
            </div>

            @php
                $panels = [
                    'revenue' => ['chart' => ['type' => 'line', 'prefix' => '$', 'suffix' => 'K', 'labels' => $months, 'datasets' => [
                        ['label' => __('marketing.series_actual'), 'data' => [168, 174, 191, 186, 203, 219, 214, 232, 241, 236, 248, 264], 'fill' => true],
                        ['label' => __('marketing.series_forecast'), 'data' => [null, null, null, null, null, null, null, null, null, 236, 251, 271], 'dashed' => true, 'color' => '#FF8A3D'],
                    ]], 'kpis' => [[__('marketing.metric_mrr'), '$264,180', '+9.2%'], [__('marketing.metric_aov'), '$142.80', '+3.4%']]],
                    'customers' => ['chart' => ['type' => 'bar', 'labels' => $months, 'datasets' => [
                        ['label' => __('marketing.series_new'), 'data' => [1320, 1410, 1380, 1520, 1610, 1580, 1700, 1760, 1690, 1840, 1920, 2140]],
                        ['label' => __('marketing.series_lost'), 'data' => [410, 390, 430, 380, 400, 370, 360, 390, 350, 340, 330, 310], 'color' => '#FF8A3D'],
                    ]], 'kpis' => [[__('marketing.metric_customers'), '18,492', '+11.8%'], [__('marketing.metric_churn'), '2.4%', '−0.3pt']]],
                    'channels' => ['chart' => ['type' => 'doughnut', 'prefix' => '$', 'suffix' => 'K', 'centerLabel' => __('marketing.metric_revenue'), 'labels' => [__('marketing.seg_direct'), __('marketing.seg_partner'), __('marketing.seg_search'), __('marketing.seg_social'), __('marketing.seg_email')], 'datasets' => [
                        ['label' => __('marketing.metric_revenue'), 'data' => [92, 74, 51, 38, 26]],
                    ]], 'kpis' => [[__('marketing.seg_partner'), '$74K', '+41%'], [__('marketing.seg_search'), '$51K', '+4.1%']]],
                    'forecast' => ['chart' => ['type' => 'line', 'prefix' => '$', 'suffix' => 'K', 'labels' => $nextMonths, 'datasets' => [
                        ['label' => __('marketing.series_upper'), 'data' => [null, null, 264, 281, 294, 309], 'dashed' => true, 'color' => '#B8C2D6', 'fillTo' => '+2'],
                        ['label' => __('marketing.series_actual'), 'data' => [248, 264, 264, 272, 281, 290], 'fill' => true],
                        ['label' => __('marketing.series_lower'), 'data' => [null, null, 264, 263, 268, 271], 'dashed' => true, 'color' => '#B8C2D6'],
                    ]], 'kpis' => [[__('marketing.showcase_tab_forecast'), '$816K', '±3.2%'], [__('marketing.metric_retention'), '91.6%', '+0.4pt']]],
                ];
            @endphp

            @foreach ($panels as $key => $panel)
                <div role="tabpanel" data-panel="{{ $key }}" @if (! $loop->first) hidden @endif>
                    <div class="showcase-body">
                        <div style="padding:22px">
                            <div class="chart chart-lg">
                                <canvas id="chart-home-{{ $key }}" data-chart-id="chart-home-{{ $key }}"
                                        data-chart='{!! json_encode($panel['chart'], JSON_HEX_APOS) !!}'
                                        role="img" aria-label="{{ __('marketing.showcase_tab_'.$key) }}"></canvas>
                            </div>
                        </div>
                        <aside>
                            @foreach ($panel['kpis'] as [$label, $value, $change])
                                <div class="panel kpi" style="box-shadow:none">
                                    <div class="kpi-label">{{ $label }}</div>
                                    <div class="kpi-value num" style="font-size:1.6rem">{{ $value }}</div>
                                    <div class="kpi-delta is-up">{{ $change }}</div>
                                </div>
                            @endforeach
                            <div class="callout" style="border-radius:0 12px 12px 0">
                                <div class="t-small" style="font-weight:700;margin-bottom:4px">{{ __('marketing.showcase_note_title') }}</div>
                                <p class="t-small" style="margin:0">{{ __('marketing.showcase_note_'.$key) }}</p>
                            </div>
                        </aside>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================================================ Features --}}
<section class="section">
    <div class="shell">
        <div class="section-head is-center">
            <h2 class="t-1">{{ __('marketing.features_headline') }}</h2>
            <p class="lede">{{ __('marketing.features_body') }}</p>
        </div>

        @php
            $features = [
                ['', '<path d="M5 4h10l4 4v12H5z"/><path d="M14 4v5h5M8 13h8M8 17h5"/>'],
                ['is-dawn', '<path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/>'],
                ['is-violet', '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>'],
                ['is-signal', '<path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0"/>'],
                ['is-positive', '<rect x="4" y="4" width="16" height="17" rx="2"/><path d="M8 2v4M16 2v4M4 10h16"/>'],
                ['', '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/>'],
            ];
        @endphp

        <div class="grid grid-3">
            @foreach ($features as $n => [$tone, $glyph])
                <article class="panel feature-card">
                    <span class="icon-badge {{ $tone }}">{!! $icon($glyph) !!}</span>
                    <h3>{{ __('marketing.feature_'.($n + 1).'_title') }}</h3>
                    <p>{{ __('marketing.feature_'.($n + 1).'_body') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================================================ Assistant --}}
<section class="section section--deep">
    <div class="shell grid grid-2" style="align-items:center;gap:56px">
        <div class="stack">
            <h2 class="t-1">{{ __('marketing.assistant_headline') }}</h2>
            <p class="lede">{{ __('marketing.assistant_body') }}</p>
            <ul class="check-list" style="margin-top:6px">
                <li>{{ __('marketing.assistant_point_1') }}</li>
                <li>{{ __('marketing.assistant_point_2') }}</li>
                <li>{{ __('marketing.assistant_point_3') }}</li>
            </ul>
        </div>

        <div class="panel" style="box-shadow:var(--lift-3);border-radius:var(--radius-lg)">
            <div class="panel-head">
                <span class="row-tight t-4">
                    <span class="icon-badge" style="width:32px;height:32px;border-radius:10px">{!! $icon('<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/>', 16) !!}</span>
                    {{ __('marketing.assistant_panel_title') }}
                </span>
                <span class="badge badge-positive"><span class="dot dot-live"></span>{{ __('marketing.assistant_live') }}</span>
            </div>
            <div class="panel-body assistant">
                <div class="assistant-thread">
                    <div class="bubble bubble-you">{{ __('marketing.assistant_q1') }}</div>
                    <div class="bubble bubble-nx" style="animation-delay:.3s">{!! __('marketing.assistant_a1') !!}</div>
                    <div class="bubble bubble-you" style="animation-delay:.6s">{{ __('marketing.assistant_q2') }}</div>
                    <div class="bubble bubble-nx" style="animation-delay:.9s">{!! __('marketing.assistant_a2') !!}</div>
                </div>
                <div class="assistant-chips">
                    <span class="chip">{{ __('marketing.assistant_chip_1') }}</span>
                    <span class="chip">{{ __('marketing.assistant_chip_2') }}</span>
                    <span class="chip">{{ __('marketing.assistant_chip_3') }}</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================ Integrations --}}
@if ($integrations->isNotEmpty())
<section class="section">
    <div class="shell">
        <div class="spread" style="margin-bottom:40px;align-items:flex-end">
            <div class="section-head" style="margin:0">
                <h2 class="t-1">{{ __('marketing.integrations_headline') }}</h2>
                <p class="lede">{{ __('marketing.integrations_body') }}</p>
            </div>
            <a href="{{ route('integrations') }}" class="btn btn-outline">{{ __('marketing.integrations_cta') }} {!! $arrow !!}</a>
        </div>

        <div class="grid grid-4" style="gap:14px">
            @foreach ($integrations as $integration)
                <a href="{{ route('integrations') }}" class="panel logo-tile">
                    <span class="avatar avatar-initials">{{ initials_of($integration->name) }}</span>
                    <div style="min-width:0">
                        <div style="font-weight:600">{{ $integration->name }}</div>
                        <div class="t-micro faint">{{ $integration->category }}</div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============================================================ Customers --}}
@if ($caseStudies->isNotEmpty())
<section class="section section--paper">
    <div class="shell">
        <div class="section-head">
            <h2 class="t-1">{{ __('marketing.customers_headline') }}</h2>
        </div>

        <div class="grid grid-3">
            @foreach ($caseStudies as $study)
                <a href="{{ route('case-study', $study) }}" class="panel" style="overflow:hidden;display:flex;flex-direction:column">
                    @if ($study->cover_path)
                        <div class="post-cover"><img src="{{ media_url($study->cover_path, 'assets/img/editorial/default-cover.svg') }}" alt="" class="ratio-16-9" style="width:100%;object-fit:cover" loading="lazy"></div>
                    @endif
                    <div class="panel-pad stack-s" style="flex:1">
                        <span class="badge badge-brand" style="justify-self:start">{{ $study->industry }}</span>
                        <h3 class="t-3">{{ $study->headline }}</h3>
                        <p class="muted t-small" style="margin:0">{{ $study->company }}, {{ $study->region }}</p>

                        @if ($study->metrics)
                            <div class="row" style="gap:24px;margin-top:auto;padding-top:14px;border-top:1px solid var(--rule)">
                                @foreach (array_slice($study->metrics, 0, 2) as $metric)
                                    <div>
                                        <div class="display num text-gradient" style="font-size:1.5rem">{{ $metric['value'] ?? '' }}</div>
                                        <div class="t-micro faint">{{ $metric['label'] ?? '' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============================================================ Testimonials --}}
@if ($testimonials->isNotEmpty())
<section class="section">
    <div class="shell">
        <div class="section-head is-center">
            <h2 class="t-1">{{ __('marketing.testimonials_headline') }}</h2>
        </div>
        <div class="grid grid-3">
            @foreach ($testimonials as $testimonial)
                <figure class="panel quote-card" style="margin:0">
                    <div class="stack-s">
                        <div class="stars" aria-hidden="true">★★★★★</div>
                        <blockquote>“{{ $testimonial->quote }}”</blockquote>
                    </div>
                    <figcaption class="row-tight" style="gap:12px">
                        @if ($testimonial->avatar_path)
                            <img src="{{ media_url($testimonial->avatar_path, 'assets/img/avatars/placeholder.svg') }}" alt="" class="avatar avatar-lg" style="width:48px;height:48px" loading="lazy">
                        @else
                            <span class="avatar avatar-initials" style="width:48px;height:48px">{{ initials_of($testimonial->author_name) }}</span>
                        @endif
                        <div>
                            <div style="font-weight:700">{{ $testimonial->author_name }}</div>
                            <div class="t-micro muted">{{ $testimonial->author_title }}, {{ $testimonial->company }}</div>
                        </div>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============================================================ Security --}}
<section class="section--tight">
    <div class="shell">
        <div class="panel" style="border-radius:var(--radius-xl);padding:clamp(28px,4vw,48px)">
            <div class="grid grid-2" style="gap:40px;align-items:center">
                <div class="stack">
                    <span class="icon-badge is-lg is-positive">{!! $icon('<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>', 26) !!}</span>
                    <h2 class="t-2">{{ __('marketing.security_headline') }}</h2>
                    <p class="lede" style="margin:0">{{ __('marketing.security_body') }}</p>
                </div>
                <ul class="check-list">
                    @foreach (range(1, 4) as $n)
                        <li style="font-size:1.0625rem">{{ __('marketing.security_point_'.$n) }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================ Pricing --}}
<section class="section">
    <div class="shell">
        <div class="section-head is-center">
            <h2 class="t-1">{{ __('marketing.pricing_headline') }}</h2>
            <p class="lede">{{ __('marketing.pricing_body') }}</p>
        </div>

        @include('marketing.partials.plan-grid', ['plans' => $plans, 'interval' => 'monthly', 'compact' => true])

        <p class="muted" style="margin-top:24px;text-align:center">
            {{ __('marketing.pricing_footnote') }}
            <a href="{{ route('pricing') }}" class="link">{{ __('marketing.pricing_compare') }}</a>
        </p>
    </div>
</section>

{{-- ============================================================ Latest writing --}}
@if ($posts->isNotEmpty())
<section class="section section--paper">
    <div class="shell">
        <div class="spread" style="margin-bottom:36px">
            <h2 class="t-1">{{ __('marketing.blog_headline') }}</h2>
            <a href="{{ route('blog') }}" class="btn btn-outline btn-sm">{{ __('marketing.blog_cta') }} {!! $arrow !!}</a>
        </div>

        <div class="grid grid-3">
            @foreach ($posts as $post)
                @include('marketing.partials.post-card', ['post' => $post])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============================================================ FAQ --}}
@if ($faqs->isNotEmpty())
<section class="section">
    <div class="shell grid grid-2" style="gap:64px;align-items:start">
        <div class="stack" style="position:sticky;top:110px">
            <h2 class="t-1">{{ __('marketing.faq_headline') }}</h2>
            <p class="lede">{{ __('marketing.faq_body') }}</p>
            <a href="{{ route('contact') }}" class="btn btn-outline" style="justify-self:start">{{ __('marketing.faq_cta') }}</a>
        </div>

        <div data-accordion-single>
            @foreach ($faqs as $faq)
                <div class="accordion-item">
                    <button class="accordion-trigger" aria-expanded="false" aria-controls="faq-{{ $faq->id }}">
                        {{ $faq->question }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                    </button>
                    <div class="accordion-panel" id="faq-{{ $faq->id }}">
                        <div>{{ $faq->answer }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection
