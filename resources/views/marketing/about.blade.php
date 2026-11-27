@extends('layouts.marketing')
@section('title', __('about.title') . ' — ' . config('nexora.brand.name'))
@section('description', __('about.description'))

@section('content')
<x-marketing.page-header :eyebrow="__('about.eyebrow')" :title="__('about.headline')" :body="__('about.subheadline')" />

<section class="section">
    <div class="shell grid grid-4">
        @foreach ($stats as $stat)
            <div class="panel kpi">
                <div class="kpi-label">{{ $stat['label'] }}</div>
                <div class="kpi-value num">{{ $stat['value'] }}</div>
            </div>
        @endforeach
    </div>
</section>

<section class="section section--paper">
    <div class="shell grid grid-2" style="gap:56px;align-items:start">
        <div class="prose">
            <h2>{{ __('about.story_headline') }}</h2>
            <p>{{ __('about.story_p1') }}</p>
            <p>{{ __('about.story_p2') }}</p>
            <p>{{ __('about.story_p3') }}</p>
        </div>

        <div class="stack">
            @foreach ([
                [__('about.value_1_title'), __('about.value_1_body')],
                [__('about.value_2_title'), __('about.value_2_body')],
                [__('about.value_3_title'), __('about.value_3_body')],
            ] as [$valueTitle, $valueBody])
                <div class="panel panel-pad stack-s">
                    <h3 class="t-4">{{ $valueTitle }}</h3>
                    <p class="t-small muted">{{ $valueBody }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

@if ($team->isNotEmpty())
<section class="section">
    <div class="shell">
        <h2 class="t-2" style="margin-bottom:28px">{{ __('about.team_headline') }}</h2>
        <div class="grid grid-4">
            @foreach ($team as $member)
                <div class="panel panel-pad stack-s">
                    @if ($member->photo_path)
                        <img src="{{ media_url($member->photo_path, 'assets/img/avatars/placeholder.svg') }}" alt="" class="avatar avatar-lg" loading="lazy">
                    @else
                        <span class="avatar avatar-lg avatar-initials">{{ initials_of($member->name) }}</span>
                    @endif
                    <div>
                        <div class="t-4">{{ $member->name }}</div>
                        <div class="t-small muted">{{ $member->role }}</div>
                        @if ($member->location)<div class="t-micro faint">{{ $member->location }}</div>@endif
                    </div>
                    @if ($member->bio)<p class="t-small muted">{{ Str::limit($member->bio, 120) }}</p>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if ($openings->isNotEmpty())
<section class="section section--paper">
    <div class="shell">
        <div class="spread" style="margin-bottom:22px">
            <h2 class="t-2">{{ __('about.jobs_headline') }}</h2>
            <a href="{{ route('careers') }}" class="btn btn-outline btn-sm">{{ __('about.jobs_cta') }}</a>
        </div>
        <div class="panel">
            @foreach ($openings as $opening)
                <div class="spread" style="padding:16px 20px;border-bottom:1px solid var(--rule)">
                    <div>
                        <div class="t-4">{{ $opening->title }}</div>
                        <div class="t-micro faint">{{ $opening->department }} · {{ $opening->location }} · {{ $opening->employment_type }}</div>
                    </div>
                    <a href="{{ route('careers') }}#{{ $opening->slug }}" class="btn btn-quiet btn-sm">{{ __('common.view') }}</a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
