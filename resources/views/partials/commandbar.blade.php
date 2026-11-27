@php
    $commands = collect([
        ['label' => __('nav.overview'),      'url' => route('features'),     'group' => __('nav.product')],
        ['label' => __('nav.integrations'),  'url' => route('integrations'), 'group' => __('nav.product')],
        ['label' => __('nav.pricing'),       'url' => route('pricing'),      'group' => __('nav.product')],
        ['label' => __('nav.by_industry'),   'url' => route('solutions'),    'group' => __('nav.solutions')],
        ['label' => __('nav.insights'),      'url' => route('blog'),         'group' => __('nav.company')],
        ['label' => __('nav.about'),         'url' => route('about'),        'group' => __('nav.company')],
        ['label' => __('nav.careers'),       'url' => route('careers'),      'group' => __('nav.company')],
        ['label' => __('nav.contact'),       'url' => route('contact'),      'group' => __('nav.company')],
    ]);

    if (auth()->check()) {
        $commands = $commands->prepend(['label' => __('nav.dashboard'), 'url' => route('account.dashboard'), 'group' => __('nav.account')])
            ->push(['label' => __('nav.reports'), 'url' => route('account.reports.index'), 'group' => __('nav.account')])
            ->push(['label' => __('nav.billing'), 'url' => route('account.billing.index'), 'group' => __('nav.account')])
            ->push(['label' => __('nav.security'), 'url' => route('account.security.index'), 'group' => __('nav.account')]);
    }

    if (auth()->check() && auth()->user()->isAdmin()) {
        $commands = $commands->push(['label' => __('nav.admin_console'), 'url' => route('admin.dashboard'), 'group' => __('nav.admin')])
            ->push(['label' => __('nav.people'), 'url' => route('admin.users.index'), 'group' => __('nav.admin')])
            ->push(['label' => __('nav.settings'), 'url' => route('admin.system.settings'), 'group' => __('nav.admin')]);
    }
@endphp

<div class="overlay" role="dialog" aria-modal="true" aria-label="{{ __('common.search') }}">
    <div class="modal commandbar" id="commandbar" data-commands='@json($commands->values())'>
        <input type="search" placeholder="{{ __('common.search_placeholder') }}" aria-label="{{ __('common.search') }}" autocomplete="off">
        <div id="commandResults" role="listbox"></div>
        <div class="panel-foot t-micro faint row-tight">
            <kbd>↑ ↓</kbd> {{ __('common.to_navigate') }} · <kbd>↵</kbd> {{ __('common.to_open') }} · <kbd>esc</kbd> {{ __('common.to_close') }}
        </div>
    </div>
</div>
