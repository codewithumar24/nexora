@extends('layouts.marketing')
@section('title', $study->company . ' — ' . config('nexora.brand.name'))
@section('description', $study->headline)

@section('content')
<x-marketing.page-header :eyebrow="$study->industry" :title="$study->headline" :body="$study->company . ' · ' . $study->region" />

<section class="section">
    <div class="shell grid grid-sidebar" style="align-items:start">
        <article class="prose">
            <h2>{{ __('solutions.challenge') }}</h2>
            <p>{{ $study->challenge }}</p>
            <h2>{{ __('solutions.approach') }}</h2>
            <p>{{ $study->solution }}</p>
            <h2>{{ __('solutions.outcome') }}</h2>
            <p>{{ $study->outcome }}</p>
        </article>

        <aside class="stack">
            @if ($study->metrics)
                <div class="panel panel-pad stack">
                    <h3 class="t-4">{{ __('solutions.results') }}</h3>
                    @foreach ($study->metrics as $metric)
                        <div>
                            <div class="display num" style="font-size:1.75rem;color:var(--brand)">{{ $metric['value'] ?? '' }}</div>
                            <div class="t-small muted">{{ $metric['label'] ?? '' }}</div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="callout">
                <p class="t-small" style="margin:0">{{ __('solutions.cta_body') }}</p>
                <a href="{{ route('contact') }}" class="btn btn-primary btn-sm" style="margin-top:12px">{{ __('solutions.cta_button') }}</a>
            </div>
        </aside>
    </div>
</section>

@if ($related->isNotEmpty())
<section class="section section--paper">
    <div class="shell">
        <h2 class="t-2" style="margin-bottom:24px">{{ __('solutions.related') }}</h2>
        <div class="grid grid-3">
            @foreach ($related as $other)
                <a href="{{ route('case-study', $other) }}" class="panel panel-pad stack-s">
                    <span class="badge">{{ $other->industry }}</span>
                    <h3 class="t-4">{{ $other->company }}</h3>
                    <p class="t-small muted">{{ Str::limit($other->headline, 90) }}</p>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
