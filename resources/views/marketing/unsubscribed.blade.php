@extends('layouts.marketing')
@section('title', __('marketing.unsubscribed_title'))

@section('content')
<section class="section">
    <div class="shell" style="max-width:56ch">
        <div class="stack">
            <h1 class="t-1">{{ __('marketing.unsubscribed_title') }}</h1>
            <p class="lede">{{ __('marketing.unsubscribed_body', ['email' => $email]) }}</p>
            <div class="row">
                <a href="{{ route('home') }}" class="btn btn-primary">{{ __('common.back_home') }}</a>
                <a href="{{ route('contact') }}" class="btn btn-outline">{{ __('marketing.unsubscribed_feedback') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
