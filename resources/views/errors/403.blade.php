@extends('layouts.marketing')
@section('title', __('errors.403_title'))

@section('no_cta', '1')
@section('content')
<section class="section canvas-grid" style="min-height:56vh;display:grid;place-content:center;text-align:center">
    <div class="shell stack" style="max-width:52ch">
        <span class="display num" style="font-size:clamp(4rem,12vw,7rem);color:var(--rule-strong);line-height:1">403</span>
        <h1 class="t-1">{{ __('errors.403_title') }}</h1>
        <p class="lede" style="margin-inline:auto">{{ __('errors.403_body') }}</p>
        <div class="row" style="justify-content:center">
            <a href="{{ route('home') }}" class="btn btn-primary">{{ __('common.back_home') }}</a>
            <a href="{{ route('contact') }}" class="btn btn-outline">{{ __('nav.contact') }}</a>
        </div>
    </div>
</section>
@endsection
