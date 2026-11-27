<?php

namespace App\Providers;

use App\Models\EmailLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [];

    public function boot(): void
    {
        // Every outbound message lands in email_logs for the admin console.
        Event::listen(MessageSent::class, function (MessageSent $event) {
            $to = collect($event->message->getTo())->keys()->first();

            EmailLog::create([
                'user_id'  => \App\Models\User::where('email', $to)->value('id'),
                'to_email' => (string) $to,
                'subject'  => (string) $event->message->getSubject(),
                'mailable' => $event->data['__laravel_notification'] ?? null,
                'status'   => 'sent',
                'sent_at'  => now(),
            ]);
        });

        Event::listen(Login::class, function (Login $event) {
            // The AuthenticationService already writes login history; this hook
            // exists for anything that logs in outside that path.
            if (! session()->has('login_method')) {
                session()->put('login_method', 'session');
            }
        });

        Event::listen(Logout::class, fn () => session()->forget(['two_factor_confirmed', 'login_method']));
    }

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
