@extends('layouts.marketing')
@section('title', __('solutions.title') . ' — ' . config('nexora.brand.name'))
@section('description', __('solutions.description'))

@section('content')
<x-marketing.page-header :eyebrow="__('solutions.eyebrow')" :title="__('solutions.headline')" :body="__('solutions.subheadline')" />

<section class="section">
    <div class="shell stack-l">
        @forelse ($caseStudies as $industry => $studies)
            <div class="stack">
                <div class="spread">
                    <h2 class="t-2">{{ $industry }}</h2>
                    <span class="badge">{{ trans_choice('solutions.study_count', $studies->count(), ['count' => $studies->count()]) }}</span>
                </div>

                <div class="grid grid-3">
                    @foreach ($studies as $study)
                        <a href="{{ route('case-study', $study) }}" class="panel panel-pad stack-s">
                            <h3 class="t-4">{{ $study->company }}</h3>
                            <p class="t-small muted">{{ $study->headline }}</p>
                            @if ($study->metrics)
                                <div class="row" style="gap:18px;margin-top:8px">
                                    @foreach (array_slice($study->metrics, 0, 3) as $metric)
                                        <div>
                                            <div class="display num" style="font-size:1.25rem;color:var(--brand)">{{ $metric['value'] ?? '' }}</div>
                                            <div class="t-micro faint">{{ $metric['label'] ?? '' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <x-empty :title="__('solutions.empty_title')" :body="__('solutions.empty_body')" />
        @endforelse
    </div>
</section>

@if ($testimonials->isNotEmpty())
<section class="section section--paper">
    <div class="shell grid grid-3">
        @foreach ($testimonials as $testimonial)
            <blockquote class="panel panel-pad stack-s" style="margin:0">
                <p class="t-small">"{{ $testimonial->quote }}"</p>
                <footer class="row-tight">
                    <span class="avatar avatar-sm avatar-initials">{{ initials_of($testimonial->author_name) }}</span>
                    <div class="t-micro">
                        <div style="font-weight:600">{{ $testimonial->author_name }}</div>
                        <div class="faint">{{ $testimonial->company }}</div>
                    </div>
                </footer>
            </blockquote>
        @endforeach
    </div>
</section>
@endif
@endsection
