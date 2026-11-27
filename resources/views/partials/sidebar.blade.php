@php
    $isAdminArea = request()->routeIs('admin.*');
    $user = auth()->user();
@endphp

<aside class="sidebar" id="appSidebar" aria-label="{{ __('common.section_navigation') }}">
    <a href="{{ route('home') }}" class="wordmark" style="padding-inline:8px">
        <span class="wordmark-mark">@include('partials.mark')</span>{{ config('nexora.brand.name') }}
    </a>

    @if ($isAdminArea)
        <div class="side-group">
            <span class="side-title">{{ __('nav.overview') }}</span>
            <a href="{{ route('admin.dashboard') }}" class="side-link {{ active_class('admin.dashboard') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg><span>{{ __('nav.console') }}</span></a>
        </div>

        @anypermission('users.view', 'roles.manage')
        <div class="side-group">
            <span class="side-title">{{ __('nav.people') }}</span>
            @permission('users.view')
                <a href="{{ route('admin.users.index') }}" class="side-link {{ active_class('admin.users.*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c1-4 3.8-6 7-6s6 2 7 6M16 4a4 4 0 010 8M19 15c1.5.8 2.5 2.8 3 6"/></svg><span>{{ __('nav.users') }}</span></a>
            @endpermission
            @permission('roles.manage')
                <a href="{{ route('admin.roles.index') }}" class="side-link {{ active_class('admin.roles.*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/></svg><span>{{ __('nav.roles') }}</span></a>
                <a href="{{ route('admin.permissions.index') }}" class="side-link {{ active_class('admin.permissions.*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 118 0v3"/></svg><span>{{ __('nav.permissions') }}</span></a>
            @endpermission
        </div>
        @endanypermission

        @permission('billing.view')
        <div class="side-group">
            <span class="side-title">{{ __('nav.revenue') }}</span>
            <a href="{{ route('admin.billing.overview') }}" class="side-link {{ active_class('admin.billing.overview') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg><span>{{ __('nav.overview') }}</span></a>
            <a href="{{ route('admin.billing.plans') }}" class="side-link {{ active_class('admin.billing.plans') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 12l9 4 9-4M3 17l9 4 9-4"/></svg><span>{{ __('nav.plans') }}</span></a>
            <a href="{{ route('admin.billing.subscriptions') }}" class="side-link {{ active_class('admin.billing.subscriptions') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 0115-6.7L21 8M21 3v5h-5M21 12a9 9 0 01-15 6.7L3 16M3 21v-5h5"/></svg><span>{{ __('nav.subscriptions') }}</span></a>
            <a href="{{ route('admin.billing.invoices') }}" class="side-link {{ active_class('admin.billing.invoices*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg><span>{{ __('nav.invoices') }}</span></a>
            <a href="{{ route('admin.billing.coupons') }}" class="side-link {{ active_class('admin.billing.coupons') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9V6a1 1 0 011-1h16a1 1 0 011 1v3a3 3 0 000 6v3a1 1 0 01-1 1H4a1 1 0 01-1-1v-3a3 3 0 000-6z"/><path d="M13 5v14" stroke-dasharray="2 2"/></svg><span>{{ __('nav.coupons') }}</span></a>
        </div>
        @endpermission

        @permission('content.view')
        <div class="side-group">
            <span class="side-title">{{ __('nav.content') }}</span>
            <a href="{{ route('admin.content.posts.index') }}" class="side-link {{ active_class('admin.content.posts.*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h10l4 4v12H5z"/><path d="M14 4v5h5M8 13h8M8 17h5"/></svg><span>{{ __('nav.articles') }}</span></a>
            <a href="{{ route('admin.content.case-studies') }}" class="side-link {{ active_class('admin.content.case-studies') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 012-2h2a2 2 0 012 2v2"/></svg><span>{{ __('nav.case_studies') }}</span></a>
            <a href="{{ route('admin.content.testimonials') }}" class="side-link {{ active_class('admin.content.testimonials') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg><span>{{ __('nav.testimonials') }}</span></a>
            <a href="{{ route('admin.content.faqs') }}" class="side-link {{ active_class('admin.content.faqs') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 015 .5c0 1.5-2.5 2-2.5 3.5M12 17v.5"/></svg><span>{{ __('nav.faqs') }}</span></a>
            <a href="{{ route('admin.content.pages') }}" class="side-link {{ active_class('admin.content.pages') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h10a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z"/><path d="M9 8h6M9 12h6M9 16h3"/></svg><span>{{ __('nav.pages') }}</span></a>
            <a href="{{ route('admin.content.team') }}" class="side-link {{ active_class('admin.content.team') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg><span>{{ __('nav.team') }}</span></a>
            <a href="{{ route('admin.content.jobs') }}" class="side-link {{ active_class('admin.content.jobs') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 012-2h2a2 2 0 012 2v2M3 12h18"/></svg><span>{{ __('nav.jobs') }}</span></a>
        </div>
        @endpermission

        @permission('support.view')
        <div class="side-group">
            <span class="side-title">{{ __('nav.support') }}</span>
            <a href="{{ route('admin.support.messages') }}" class="side-link {{ active_class('admin.support.messages*') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7l8 6 8-6"/></svg><span>{{ __('nav.enquiries') }}</span>
                @if ($newMessages = \App\Models\ContactMessage::where('status', 'new')->count())
                    <span class="count">{{ $newMessages }}</span>
                @endif
            </a>
            <a href="{{ route('admin.support.tickets') }}" class="side-link {{ active_class('admin.support.tickets*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9V6a1 1 0 011-1h16a1 1 0 011 1v3a3 3 0 000 6v3a1 1 0 01-1 1H4a1 1 0 01-1-1v-3a3 3 0 000-6z"/></svg><span>{{ __('nav.tickets') }}</span></a>
            <a href="{{ route('admin.support.demos') }}" class="side-link {{ active_class('admin.support.demos') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4M10 8l4 2-4 2z"/></svg><span>{{ __('nav.demo_requests') }}</span></a>
            <a href="{{ route('admin.support.subscribers') }}" class="side-link {{ active_class('admin.support.subscribers') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 6l-10 7L2 6"/><rect x="2" y="4" width="20" height="16" rx="3"/></svg><span>{{ __('nav.subscribers') }}</span></a>
        </div>
        @endpermission

        <div class="side-group">
            <span class="side-title">{{ __('nav.system') }}</span>
            @permission('settings.view')
                <a href="{{ route('admin.system.settings') }}" class="side-link {{ active_class('admin.system.settings') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 01-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 010-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 014 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 010 4h-.1a1.7 1.7 0 00-1.5 1z"/></svg><span>{{ __('nav.settings') }}</span></a>
                <a href="{{ route('admin.system.flags') }}" class="side-link {{ active_class('admin.system.flags') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V4M4 4h13l-2 4 2 4H4"/></svg><span>{{ __('nav.feature_flags') }}</span></a>
                <a href="{{ route('admin.system.announcements') }}" class="side-link {{ active_class('admin.system.announcements') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11v2a1 1 0 001 1h2l5 4V6L6 10H4a1 1 0 00-1 1zM16 8a5 5 0 010 8"/></svg><span>{{ __('nav.announcements') }}</span></a>
                <a href="{{ route('admin.system.languages') }}" class="side-link {{ active_class('admin.system.languages') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/></svg><span>{{ __('nav.languages') }}</span></a>
            @endpermission
            @permission('logs.view')
                <a href="{{ route('admin.system.activity') }}" class="side-link {{ active_class('admin.system.activity') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg><span>{{ __('nav.activity') }}</span></a>
                <a href="{{ route('admin.system.audit') }}" class="side-link {{ active_class('admin.system.audit') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2h9"/></svg><span>{{ __('nav.audit') }}</span></a>
                <a href="{{ route('admin.system.security') }}" class="side-link {{ active_class('admin.system.security') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/></svg><span>{{ __('nav.security') }}</span></a>
                <a href="{{ route('admin.system.emails') }}" class="side-link {{ active_class('admin.system.emails') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v12H5.2L4 17.2z"/><path d="M8 9h8M8 12h5"/></svg><span>{{ __('nav.messages_log') }}</span></a>
            @endpermission
            @permission('exports.create')
                <a href="{{ route('admin.exports.index') }}" class="side-link {{ active_class('admin.exports.*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg><span>{{ __('nav.exports') }}</span></a>
            @endpermission
            @permission('system.maintenance')
                <a href="{{ route('admin.system.maintenance') }}" class="side-link {{ active_class('admin.system.maintenance') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a4 4 0 00-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 005.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/></svg><span>{{ __('nav.maintenance') }}</span></a>
            @endpermission
        </div>

    @else
        <div class="side-group">
            <span class="side-title">{{ __('nav.measure') }}</span>
            <a href="{{ route('account.dashboard') }}" class="side-link {{ active_class('account.dashboard') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg><span>{{ __('nav.dashboard') }}</span></a>
            <a href="{{ route('account.analytics') }}" class="side-link {{ active_class('account.analytics') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg><span>{{ __('nav.analytics') }}</span></a>
            <a href="{{ route('account.reports.index') }}" class="side-link {{ active_class('account.reports.*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h10l4 4v12H5z"/><path d="M14 4v5h5M9 17v-3M12 17v-6M15 17v-2"/></svg><span>{{ __('nav.reports') }}</span></a>
            <a href="{{ route('account.alerts.index') }}" class="side-link {{ active_class('account.alerts.*') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0"/></svg><span>{{ __('nav.alerts') }}</span>
                @php $openAlerts = $user?->currentOrganization?->alerts()->unresolved()->count() ?? 0; @endphp
                @if ($openAlerts)<span class="count">{{ $openAlerts }}</span>@endif
            </a>
        </div>

        <div class="side-group">
            <span class="side-title">{{ __('nav.workspace') }}</span>
            <a href="{{ route('account.workspace.sources') }}" class="side-link {{ active_class('account.workspace.sources') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/></svg><span>{{ __('nav.data_sources') }}</span></a>
            <a href="{{ route('account.workspace.edit') }}" class="side-link {{ active_class('account.workspace.edit') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c1-4 3.8-6 7-6s6 2 7 6M16 4a4 4 0 010 8M19 15c1.5.8 2.5 2.8 3 6"/></svg><span>{{ __('nav.team_and_settings') }}</span></a>
            <a href="{{ route('account.billing.index') }}" class="side-link {{ active_class('account.billing.*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h4"/></svg><span>{{ __('nav.billing') }}</span></a>
        </div>

        <div class="side-group">
            <span class="side-title">{{ __('nav.you') }}</span>
            <a href="{{ route('account.profile') }}" class="side-link {{ active_class('account.profile') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg><span>{{ __('nav.profile') }}</span></a>
            <a href="{{ route('account.security.index') }}" class="side-link {{ active_class('account.security.*') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/></svg><span>{{ __('nav.security') }}</span></a>
            <a href="{{ route('account.notifications.index') }}" class="side-link {{ active_class('account.notifications.*') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0"/></svg><span>{{ __('nav.notifications') }}</span>
                @if (($unreadCount ?? 0) > 0)<span class="count">{{ $unreadCount }}</span>@endif
            </a>
        </div>

        @admin
            <div class="side-group">
                <a href="{{ route('admin.dashboard') }}" class="side-link"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/></svg><span>{{ __('nav.admin_console') }}</span></a>
            </div>
        @endadmin
    @endif

    <div class="side-user">
        <div class="row-tight" style="gap:10px">
            @if ($user?->avatar_path)
                <img src="{{ $user->avatar_url }}" alt="" class="avatar avatar-sm">
            @else
                <span class="avatar avatar-sm avatar-initials">{{ $user?->initials }}</span>
            @endif
            <div style="min-width:0;flex:1">
                <div class="t-small" style="color:var(--ink);font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $user?->name }}</div>
                <div class="t-micro faint">{{ $user?->primaryRole()?->name }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="side-link" style="width:100%;border:0;background:none;cursor:pointer;text-align:start;font-family:inherit;margin-top:8px">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg><span>{{ __('nav.sign_out') }}</span>
            </button>
        </form>
    </div>
</aside>
