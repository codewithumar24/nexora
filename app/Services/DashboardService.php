<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;

/** Assembles everything the customer dashboard renders in one pass. */
class DashboardService
{
    public function __construct(protected MetricService $metrics) {}

    public function overview(Organization $org, string $range = '30d'): array
    {
        return [
            'range'      => $range,
            'kpis'       => $this->metrics->kpis($org, ['revenue', 'customers', 'conversion_rate', 'average_order_value'], $range),
            'revenue'    => $this->metrics->series($org, 'revenue', $range),
            'customers'  => $this->metrics->series($org, 'customers', $range),
            'channels'   => $this->metrics->breakdown($org, 'revenue', $range),
            'regions'    => $this->metrics->breakdown($org, 'customers', $range),
            'forecast'   => $this->metrics->forecastSeries($org, 'revenue', 90),
            'insights'   => $org->insights()->visible()->limit(4)->get(),
            'alerts'     => $org->alerts()->unresolved()->latest()->limit(6)->get(),
            'sources'    => $org->dataSources()->with('integration')->orderByDesc('last_synced_at')->limit(6)->get(),
            'reports'    => $org->reports()->latest()->limit(5)->get(),
        ];
    }

    public function adminOverview(string $range = '30d'): array
    {
        [$from, $to] = range_to_dates($range);

        return [
            'range'          => $range,
            'totalUsers'     => User::count(),
            'newUsers'       => User::whereBetween('created_at', [$from, $to->copy()->endOfDay()])->count(),
            'activeUsers'    => User::where('last_login_at', '>=', now()->subDays(30))->count(),
            'suspended'      => User::whereIn('status', ['suspended', 'banned'])->count(),
            'mrr'            => \App\Models\Subscription::where('status', 'active')
                                    ->get()
                                    ->sum(fn ($s) => $s->interval === 'yearly' ? (float) $s->amount / 12 : (float) $s->amount),
            'trials'         => \App\Models\Subscription::where('status', 'trialing')->count(),
            'openInvoices'   => \App\Models\Invoice::where('status', 'open')->count(),
            'overdue'        => \App\Models\Invoice::overdue()->count(),
            'revenueToDate'  => (float) \App\Models\Invoice::where('status', 'paid')->sum('total'),
            'unreadMessages' => \App\Models\ContactMessage::unhandled()->count(),
            'openTickets'    => \App\Models\Ticket::open()->count(),
            'failedLogins'   => \App\Models\LoginHistory::failed()->where('created_at', '>=', now()->subDay())->count(),
            'signupSeries'   => $this->signupSeries($from, $to),
            'revenueSeries'  => $this->revenueSeries($from, $to),
            'recentUsers'    => User::with('roles')->latest()->limit(8)->get(),
            'recentActivity' => \App\Models\ActivityLog::with('user')->latest()->limit(12)->get(),
        ];
    }

    protected function signupSeries($from, $to): array
    {
        $rows = User::selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->whereBetween('created_at', [$from, $to->copy()->endOfDay()])
            ->groupBy('day')->pluck('total', 'day');

        return collect($from->daysUntil($to)->toArray())
            ->map(fn ($d) => ['label' => $d->format('j M'), 'value' => (int) ($rows[$d->toDateString()] ?? 0)])
            ->all();
    }

    protected function revenueSeries($from, $to): array
    {
        $rows = \App\Models\Invoice::selectRaw('issued_on as day, SUM(total) as total')
            ->where('status', 'paid')
            ->whereBetween('issued_on', [$from, $to])
            ->groupBy('day')->pluck('total', 'day');

        return collect($from->daysUntil($to)->toArray())
            ->map(fn ($d) => ['label' => $d->format('j M'), 'value' => (float) ($rows[$d->toDateString()] ?? 0)])
            ->all();
    }
}
