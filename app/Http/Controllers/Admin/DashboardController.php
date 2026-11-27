<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboards) {}

    public function index(Request $request)
    {
        return view('admin.dashboard', $this->dashboards->adminOverview($request->query('range', '30d')) + [
            'health' => $this->systemHealth(),
        ]);
    }

    /** Live tiles poll this. */
    public function health()
    {
        return response()->json($this->systemHealth());
    }

    protected function systemHealth(): array
    {
        $started = microtime(true);
        DB::select('select 1');
        $dbLatency = round((microtime(true) - $started) * 1000, 1);

        return [
            'database'     => ['status' => $dbLatency < 200 ? 'operational' : 'degraded', 'latency_ms' => $dbLatency],
            'queue'        => [
                'status'  => DB::table('failed_jobs')->where('failed_at', '>=', now()->subHour())->count() > 5 ? 'degraded' : 'operational',
                'pending' => DB::table('jobs')->count(),
                'failed'  => DB::table('failed_jobs')->count(),
            ],
            'mail'         => [
                'status' => \App\Models\EmailLog::where('status', 'failed')->where('created_at', '>=', now()->subDay())->count() > 10 ? 'degraded' : 'operational',
                'sent_today' => \App\Models\EmailLog::where('status', 'sent')->whereDate('created_at', today())->count(),
            ],
            'integrations' => [
                'status'  => \App\Models\DataSource::where('status', 'error')->count() > 0 ? 'degraded' : 'operational',
                'errored' => \App\Models\DataSource::where('status', 'error')->count(),
                'total'   => \App\Models\DataSource::count(),
            ],
            'storage'      => ['status' => 'operational', 'exports' => \App\Models\Export::where('status', 'ready')->count()],
            'checked_at'   => now()->toIso8601String(),
        ];
    }
}
