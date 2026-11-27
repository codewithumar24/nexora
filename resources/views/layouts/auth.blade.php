@extends('layouts.base')

@section('body')
    <main id="main" class="auth">
        {{-- Form side --}}
        <div class="auth-side">
            <div class="spread">
                <a href="{{ route('home') }}" class="wordmark">
                    <span class="wordmark-mark">@include('partials.mark')</span>
                    {{ config('nexora.brand.name') }}
                </a>
                <a href="{{ route('home') }}" class="btn btn-quiet btn-sm">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="transform:scaleX({{ ($textDirection ?? 'ltr') === 'rtl' ? '-1' : '1' }})"><path d="M15 18l-6-6 6-6"/></svg>
                    {{ __('common.home') }}
                </a>
            </div>

            <div class="auth-form">
                @yield('form')
            </div>

            <div class="auth-foot">
                <span>&copy; {{ date('Y') }} {{ config('nexora.brand.name') }}</span>
                <span class="row-tight" style="gap:14px">
                    <a href="{{ route('page', 'privacy') }}">{{ __('common.privacy') }}</a>
                    <a href="{{ route('page', 'terms') }}">{{ __('common.terms') }}</a>
                    <a href="{{ route('contact') }}">{{ __('nav.contact') }}</a>
                </span>
            </div>
        </div>

        {{-- Scene side: every source flowing into one brief --}}
        <aside class="auth-scene" aria-hidden="true">
            @section('aside')
                @include('partials.auth-aside-default')
            @show
        </aside>
    </main>
@endsection
