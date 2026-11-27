<header class="topbar">
    <div class="shell topbar-inner">
        <a href="{{ route('home') }}" class="wordmark" aria-label="{{ config('nexora.brand.name') }} — {{ __('common.home') }}">
            <span class="wordmark-mark">@include('partials.mark')</span>
            {{ config('nexora.brand.name') }}
        </a>

        <nav class="nav" aria-label="{{ __('common.primary_navigation') }}">
            <a href="{{ route('features') }}"     class="nav-link {{ active_class('features') }}">{{ __('nav.product') }}</a>
            <a href="{{ route('solutions') }}"    class="nav-link {{ active_class(['solutions', 'case-study']) }}">{{ __('nav.solutions') }}</a>
            <a href="{{ route('integrations') }}" class="nav-link {{ active_class('integrations') }}">{{ __('nav.integrations') }}</a>
            <a href="{{ route('pricing') }}"      class="nav-link {{ active_class('pricing') }}">{{ __('nav.pricing') }}</a>
            <a href="{{ route('blog') }}"         class="nav-link {{ active_class(['blog', 'blog.show']) }}">{{ __('nav.insights') }}</a>
            <a href="{{ route('about') }}"        class="nav-link {{ active_class(['about', 'careers']) }}">{{ __('nav.company') }}</a>
        </nav>

        <div class="row-tight">
            <button class="btn btn-icon btn-outline" data-command-open aria-label="{{ __('common.search_hint') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/>
                </svg>
            </button>

            @auth
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.dashboard') }}"
                   class="btn btn-primary btn-sm">{{ __('nav.open_dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-quiet btn-sm" style="display:none" data-desktop-only>{{ __('nav.sign_in') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">
                    {{ __('nav.start_trial') }}
                    <svg class="arrow" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            @endauth

            <button id="drawerOpen" class="btn btn-icon btn-outline" aria-expanded="false" aria-controls="drawer"
                    aria-label="{{ __('common.open_menu') }}" data-mobile-only>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>
    </div>
</header>

@push('styles')
<style>
    @media (min-width: 1061px) { [data-mobile-only] { display: none; } [data-desktop-only] { display: inline-flex !important; } }
    @media (max-width: 520px) { .topbar .btn-primary { display: none; } .topbar .wordmark { font-size: 1.0625rem; } }
</style>
@endpush
