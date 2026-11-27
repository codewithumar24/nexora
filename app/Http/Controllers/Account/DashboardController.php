<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\AssistantService;
use App\Services\DashboardService;
use App\Services\MetricService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboards,
        protected MetricService $metrics,
        protected AssistantService $assistant,
    ) {}

    public function index(Request $request)
    {
        $org = $request->user()->currentOrganization;

        if (! $org) {
            return redirect()->route('account.workspace.create');
        }

        $range = $request->query('range', '30d');

        return view('account.dashboard', $this->dashboards->overview($org, $range) + [
            'organization' => $org,
        ]);
    }

    /** Charts and KPI tiles re-fetch through this when the range filter changes. */
    public function data(Request $request)
    {
        $request->validate([
            'range'   => ['nullable', 'in:7d,30d,90d,6m,1y,mtd,qtd,ytd'],
            'metrics' => ['nullable', 'array'],
        ]);

        $org = $request->user()->currentOrganization;
        $range = $request->query('range', '30d');
        $keys = $request->input('metrics', ['revenue', 'customers', 'conversion_rate', 'average_order_value']);

        return response()->json([
            'range'  => $range,
            'kpis'   => $this->metrics->kpis($org, $keys, $range),
            'series' => $this->metrics->multiSeries($org, array_slice($keys, 0, 3), $range),
            'breakdown' => $this->metrics->breakdown($org, $keys[0], $range),
        ]);
    }

    public function analytics(Request $request)
    {
        $org = $request->user()->currentOrganization;
        $range = $request->query('range', '30d');
        $tab = $request->query('tab', 'revenue');

        $tabs = [
            'revenue'   => ['revenue', 'mrr', 'average_order_value', 'refund_rate'],
            'customers' => ['customers', 'new_customers', 'retention_rate', 'churn_rate'],
            'sales'     => ['orders', 'conversion_rate', 'average_order_value', 'pipeline_value'],
            'marketing' => ['sessions', 'signups', 'cost_per_acquisition', 'conversion_rate'],
        ];

        $keys = $tabs[$tab] ?? $tabs['revenue'];

        return view('account.analytics', [
            'organization' => $org,
            'range'        => $range,
            'tab'          => $tab,
            'tabs'         => array_keys($tabs),
            'kpis'         => $this->metrics->kpis($org, $keys, $range),
            'series'       => $this->metrics->multiSeries($org, $keys, $range),
            'breakdown'    => $this->metrics->breakdown($org, $keys[0], $range),
            'forecast'     => $this->metrics->forecastSeries($org, $keys[0], 60),
        ]);
    }

    public function ask(Request $request)
    {
        $request->validate(['question' => ['required', 'string', 'max:400']]);

        $answer = $this->assistant->answer(
            $request->user()->currentOrganization,
            $request->input('question'),
            $request->input('range', '30d'),
        );

        return response()->json($answer);
    }
}
