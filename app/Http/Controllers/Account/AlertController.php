<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\Metric;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $org = $request->user()->currentOrganization;

        return view('account.alerts.index', [
            'alerts'   => $org->alerts()
                ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
                ->when($request->query('severity'), fn ($q, $s) => $q->severity($s))
                ->latest()->paginate(20)->withQueryString(),
            'rules'    => $org->alertRules()->with('metric')->get(),
            'metrics'  => Metric::orderBy('name')->get(),
            'counts'   => [
                'critical' => $org->alerts()->unresolved()->severity('critical')->count(),
                'warning'  => $org->alerts()->unresolved()->severity('warning')->count(),
                'info'     => $org->alerts()->unresolved()->severity('info')->count(),
            ],
        ]);
    }

    public function acknowledge(Request $request, Alert $alert)
    {
        abort_unless($alert->organization_id === $request->user()->current_organization_id, 403);

        $alert->forceFill([
            'acknowledged_at' => now(),
            'acknowledged_by' => $request->user()->id,
        ])->save();

        return back()->with('success', __('alerts.acknowledged'));
    }

    public function resolve(Request $request, Alert $alert)
    {
        abort_unless($alert->organization_id === $request->user()->current_organization_id, 403);

        $alert->forceFill(['resolved_at' => now()])->save();

        return back()->with('success', __('alerts.resolved'));
    }

    public function storeRule(Request $request)
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:120'],
            'metric_id'  => ['required', 'exists:metrics,id'],
            'operator'   => ['required', 'in:gt,lt,change_pct'],
            'threshold'  => ['required', 'numeric'],
            'window'     => ['required', 'in:1d,7d,30d'],
            'channels'   => ['required', 'array', 'min:1'],
            'channels.*' => ['in:email,in_app,sms,webhook'],
        ]);

        AlertRule::create($data + [
            'organization_id' => $request->user()->current_organization_id,
            'user_id'         => $request->user()->id,
        ]);

        return back()->with('success', __('alerts.rule_created'));
    }

    public function toggleRule(Request $request, AlertRule $rule)
    {
        abort_unless($rule->organization_id === $request->user()->current_organization_id, 403);

        $rule->forceFill(['is_active' => ! $rule->is_active])->save();

        return back()->with('success', $rule->is_active ? __('alerts.rule_resumed') : __('alerts.rule_paused'));
    }

    public function destroyRule(Request $request, AlertRule $rule)
    {
        abort_unless($rule->organization_id === $request->user()->current_organization_id, 403);

        $rule->delete();

        return back()->with('success', __('alerts.rule_deleted'));
    }
}
