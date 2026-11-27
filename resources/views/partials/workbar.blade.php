<div class="workbar">
    <div class="row-tight" style="min-width:0">
        <button class="btn btn-icon btn-outline side-toggle" type="button" data-side-toggle aria-controls="appSidebar" aria-label="{{ __('common.open_menu') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        @php $workspace = auth()->user()?->currentOrganization; @endphp

        @if ($workspace && ! request()->routeIs('admin.*'))
            @if (($workspaces ?? collect())->count() > 1)
                <form method="POST" action="#" class="row-tight" id="workspaceSwitcher">
                    @csrf
                    <label class="visually-hidden" for="workspaceSelect">{{ __('nav.workspace') }}</label>
                    <select id="workspaceSelect" class="select t-small" style="width:auto;padding-block:7px"
                            onchange="this.form.action='{{ url('account/workspace/switch') }}/'+this.value; this.form.submit()">
                        @foreach ($workspaces as $option)
                            <option value="{{ $option->slug }}" @selected($option->id === $workspace->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </form>
            @else
                <span class="badge badge-brand"><span class="dot"></span>{{ $workspace->name }}</span>
            @endif
        @else
            <span class="badge">{{ __('nav.admin_console') }}</span>
        @endif

        @auth
            @if (auth()->user()->onTrial() && ! request()->routeIs('admin.*'))
                <span class="badge badge-caution">
                    {{ __('billing.trial_days_left', ['days' => max(0, (int) now()->diffInDays(auth()->user()->trial_ends_at, false))]) }}
                </span>
            @endif
        @endauth
    </div>

    <div class="row-tight">
        <button class="btn btn-outline btn-sm workbar-search" data-command-open aria-label="{{ __('common.search_hint') }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/>
            </svg>
            <span class="faint">{{ __('common.search') }}</span>
            <kbd>/</kbd>
        </button>

        <div style="position:relative" data-notifications="{{ route('account.notifications.recent') }}">
            <a href="{{ route('account.notifications.index') }}" class="btn btn-icon btn-outline" aria-label="{{ __('nav.notifications') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0"/>
                </svg>
            </a>
            <span data-notification-count hidden
                  style="position:absolute;top:-5px;inset-inline-end:-5px;min-width:17px;height:17px;padding-inline:4px;
                         display:grid;place-items:center;border-radius:99px;background:var(--dawn);color:#3A1A00;
                         font-size:.625rem;font-weight:700">0</span>
        </div>

        @if (! request()->routeIs('admin.*'))
            <a href="{{ route('account.reports.index') }}" class="btn btn-primary btn-sm">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                {{ __('nav.new_report') }}
            </a>
        @endif
    </div>
</div>

@push('styles')
<style>
    .workbar-search { min-width: 200px; justify-content: flex-start; font-weight: 500; }
    .workbar-search kbd { margin-inline-start: auto; }
    @media (max-width: 760px) { .workbar-search { min-width: 0; } .workbar-search span, .workbar-search kbd { display: none; } }
</style>
@endpush
