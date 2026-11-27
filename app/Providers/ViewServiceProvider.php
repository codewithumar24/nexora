<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\Page;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** Shares the data every layout needs so controllers stay focused. */
class ViewServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->tablesReady()) {
            return;
        }

        View::composer(['layouts.*', 'partials.*'], function ($view) {
            $view->with([
                'siteName'      => setting('site_name', config('nexora.brand.name')),
                'footerPages'   => Page::where('is_published', true)->where('show_in_footer', true)->get(),
                'locales'       => config('nexora.locales'),
                'currencies'    => config('nexora.currencies'),
                'liveAnnouncement' => $this->announcementFor(),
            ]);
        });

        View::composer(['account.*', 'admin.*'], function ($view) {
            $user = auth()->user();

            $view->with([
                'unreadCount'  => $user?->unreadNotifications()->count() ?? 0,
                'workspaces'   => $user?->organizations ?? collect(),
                'impersonating'=> session()->has('impersonator_id'),
            ]);
        });
    }

    protected function announcementFor(): ?Announcement
    {
        $audience = match (true) {
            ! auth()->check()           => ['all', 'guests'],
            auth()->user()->isAdmin()   => ['all', 'users', 'admins'],
            default                     => ['all', 'users'],
        };

        return Announcement::live()->whereIn('audience', $audience)->latest()->first();
    }

    protected function tablesReady(): bool
    {
        try {
            return Schema::hasTable('settings') && Schema::hasTable('pages');
        } catch (\Throwable) {
            return false;
        }
    }
}
