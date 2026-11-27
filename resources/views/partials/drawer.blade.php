<div class="drawer" id="drawer" aria-hidden="true">
    <div class="shell spread" style="height:66px;border-bottom:1px solid var(--rule)">
        <span class="wordmark"><span class="wordmark-mark">@include('partials.mark')</span>{{ config('nexora.brand.name') }}</span>
        <button id="drawerClose" class="btn btn-icon btn-outline" aria-label="{{ __('common.close_menu') }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M18 6L6 18M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <nav class="shell" style="flex:1;overflow-y:auto;padding-block:20px" aria-label="{{ __('common.mobile_navigation') }}">
        <a href="{{ route('features') }}"     class="drawer-link">{{ __('nav.product') }}</a>
        <a href="{{ route('solutions') }}"    class="drawer-link">{{ __('nav.solutions') }}</a>
        <a href="{{ route('integrations') }}" class="drawer-link">{{ __('nav.integrations') }}</a>
        <a href="{{ route('pricing') }}"      class="drawer-link">{{ __('nav.pricing') }}</a>
        <a href="{{ route('blog') }}"         class="drawer-link">{{ __('nav.insights') }}</a>
        <a href="{{ route('about') }}"        class="drawer-link">{{ __('nav.company') }}</a>
        <a href="{{ route('contact') }}"      class="drawer-link">{{ __('nav.contact') }}</a>

        <div class="stack" style="margin-top:28px">
            @auth
                <a href="{{ route('account.dashboard') }}" class="btn btn-primary btn-block">{{ __('nav.open_dashboard') }}</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-primary btn-block">{{ __('nav.start_trial') }}</a>
                <a href="{{ route('login') }}" class="btn btn-outline btn-block">{{ __('nav.sign_in') }}</a>
            @endauth
        </div>
    </nav>
</div>
