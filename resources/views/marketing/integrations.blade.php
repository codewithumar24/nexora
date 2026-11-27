@extends('layouts.marketing')
@section('title', __('integrations.title') . ' — ' . config('nexora.brand.name'))

@section('content')
<x-marketing.page-header :eyebrow="__('integrations.eyebrow')" :title="__('integrations.headline')" :body="__('integrations.subheadline')" />

<section class="section">
    <div class="shell stack-l">
        @foreach ($integrations as $category => $items)
            <div class="stack">
                <h2 class="t-3">{{ $category }}</h2>
                <div class="grid grid-4" style="gap:12px">
                    @foreach ($items as $integration)
                        <div class="panel panel-pad stack-s">
                            <div class="row-tight">
                                <span class="avatar avatar-sm avatar-initials" style="border-radius:5px">{{ initials_of($integration->name) }}</span>
                                <span class="t-small" style="font-weight:600">{{ $integration->name }}</span>
                            </div>
                            @if ($integration->description)
                                <p class="t-micro muted">{{ Str::limit($integration->description, 90) }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="section--tight section--paper">
    <div class="shell spread">
        <div class="stack-s">
            <h2 class="t-3">{{ __('integrations.missing_headline') }}</h2>
            <p class="muted t-small">{{ __('integrations.missing_body') }}</p>
        </div>
        <a href="{{ route('contact') }}" class="btn btn-outline">{{ __('integrations.missing_cta') }}</a>
    </div>
</section>
@endsection
