<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Metric;
use App\Services\MetricService;
use Illuminate\Http\Request;

class MetricApiController extends Controller
{
    public function __construct(protected MetricService $metrics) {}

    public function index(Request $request)
    {
        $this->authorizeAbility($request, 'metrics.read');

        return response()->json([
            'data' => Metric::orderBy('category')->get()->map(fn ($m) => [
                'key' => $m->key, 'name' => $m->name, 'category' => $m->category, 'unit' => $m->unit,
            ]),
        ]);
    }

    public function show(Request $request, Metric $metric)
    {
        $this->authorizeAbility($request, 'metrics.read');

        return response()->json([
            'data' => $this->metrics->summary($this->org($request), $metric->key, $request->query('range', '30d')),
        ]);
    }

    public function series(Request $request, Metric $metric)
    {
        $this->authorizeAbility($request, 'metrics.read');

        return response()->json([
            'metric' => $metric->key,
            'range'  => $request->query('range', '30d'),
            'data'   => $this->metrics->series($this->org($request), $metric->key, $request->query('range', '30d'), $request->query('segment')),
        ]);
    }

    public function forecast(Request $request, Metric $metric)
    {
        $this->authorizeAbility($request, 'metrics.read');

        return response()->json([
            'metric' => $metric->key,
            'data'   => $this->metrics->forecastSeries($this->org($request), $metric->key, (int) $request->query('days', 90)),
        ]);
    }

    public function store(Request $request, Metric $metric)
    {
        $this->authorizeAbility($request, 'metrics.write');

        $data = $request->validate([
            'date'    => ['required', 'date'],
            'value'   => ['required', 'numeric'],
            'segment' => ['nullable', 'string', 'max:120'],
        ]);

        $value = $this->metrics->record($this->org($request), $metric->key, $data['date'], (float) $data['value'], $data['segment'] ?? null);

        return response()->json(['data' => $value], 201);
    }

    public function insights(Request $request)
    {
        $this->authorizeAbility($request, 'metrics.read');

        return response()->json([
            'data' => $this->org($request)->insights()->visible()->limit((int) $request->query('limit', 10))->get(),
        ]);
    }

    protected function org(Request $request)
    {
        $org = $request->user()->currentOrganization;
        abort_unless($org, 404, 'No workspace is selected for this token.');

        return $org;
    }

    protected function authorizeAbility(Request $request, string $ability): void
    {
        $token = $request->attributes->get('api_token');

        abort_unless($token && $token->can($ability), 403, "This token is missing the '{$ability}' ability.");
    }
}
