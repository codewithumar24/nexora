<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateReport;
use App\Models\Report;
use App\Models\ReportSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $org = $request->user()->currentOrganization;

        return view('account.reports.index', [
            'reports'   => $org->reports()->with('user')->latest()->paginate(15),
            'schedules' => ReportSchedule::where('organization_id', $org->id)->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'   => ['required', 'string', 'max:120'],
            'type'   => ['required', 'in:summary,revenue,cohort,funnel,custom'],
            'range'  => ['required', 'in:7d,30d,90d,6m,1y,mtd,qtd,ytd'],
            'format' => ['required', 'in:pdf,csv,xlsx,html'],
        ]);

        $report = Report::create($data + [
            'organization_id' => $request->user()->current_organization_id,
            'user_id'         => $request->user()->id,
            'status'          => 'queued',
        ]);

        GenerateReport::dispatch($report);

        return back()->with('success', __('reports.queued', ['name' => $report->name]));
    }

    public function show(Request $request, Report $report)
    {
        abort_unless($report->organization_id === $request->user()->current_organization_id, 403);

        return view('account.reports.show', ['report' => $report]);
    }

    public function download(Request $request, Report $report)
    {
        abort_unless($report->organization_id === $request->user()->current_organization_id, 403);
        abort_unless($report->isReady(), 404, __('reports.not_ready'));

        return Storage::disk('exports')->download($report->file_path, "{$report->name}.{$report->format}");
    }

    public function destroy(Request $request, Report $report)
    {
        abort_unless($report->organization_id === $request->user()->current_organization_id, 403);

        if ($report->file_path) {
            Storage::disk('exports')->delete($report->file_path);
        }

        $report->delete();

        return back()->with('success', __('reports.deleted'));
    }

    public function storeSchedule(Request $request)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'report_type'   => ['required', 'in:summary,revenue,cohort,funnel'],
            'frequency'     => ['required', 'in:daily,weekly,monthly,quarterly'],
            'day_of_week'   => ['nullable', 'integer', 'between:0,6'],
            'day_of_month'  => ['nullable', 'integer', 'between:1,28'],
            'send_at'       => ['required', 'date_format:H:i'],
            'recipients'    => ['required', 'array', 'min:1'],
            'recipients.*'  => ['email'],
            'format'        => ['required', 'in:pdf,csv,xlsx'],
        ]);

        $schedule = ReportSchedule::create($data + [
            'organization_id' => $request->user()->current_organization_id,
            'user_id'         => $request->user()->id,
            'timezone'        => $request->user()->timezone,
        ]);

        $schedule->forceFill(['next_run_at' => $schedule->computeNextRun()])->save();

        return back()->with('success', __('reports.schedule_created'));
    }

    public function toggleSchedule(Request $request, ReportSchedule $schedule)
    {
        abort_unless($schedule->organization_id === $request->user()->current_organization_id, 403);

        $schedule->forceFill(['is_active' => ! $schedule->is_active])->save();

        return back()->with('success', $schedule->is_active ? __('reports.schedule_resumed') : __('reports.schedule_paused'));
    }

    public function destroySchedule(Request $request, ReportSchedule $schedule)
    {
        abort_unless($schedule->organization_id === $request->user()->current_organization_id, 403);

        $schedule->delete();

        return back()->with('success', __('reports.schedule_deleted'));
    }
}
