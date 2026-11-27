<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\EmailLog;
use App\Models\Export;
use App\Models\FeatureFlag;
use App\Models\Language;
use App\Models\LoginHistory;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Models\Translation;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SystemController extends Controller
{
    public function __construct(protected ExportService $exports) {}

    /* ---------------- Settings ---------------- */

    public function settings(Request $request)
    {
        return view('admin.system.settings', [
            'groups' => Setting::orderBy('group')->get()->groupBy('group'),
            'active' => $request->query('group', 'general'),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $request->validate(['settings' => ['required', 'array']]);

        foreach ($request->input('settings', []) as $key => $value) {
            $setting = Setting::where('key', $key)->first();

            if (! $setting) {
                continue;
            }

            if ($setting->type === 'file' && $request->hasFile("files.$key")) {
                $value = $request->file("files.$key")->store('branding', 'public');
            }

            $setting->forceFill([
                'value' => $setting->type === 'boolean' ? (string) (int) (bool) $value : (is_array($value) ? json_encode($value) : (string) $value),
            ])->save();
        }

        // Booleans that were unticked never arrive in the payload.
        foreach (Setting::where('type', 'boolean')->get() as $flag) {
            if (! array_key_exists($flag->key, $request->input('settings', []))) {
                $flag->forceFill(['value' => '0'])->save();
            }
        }

        Cache::forget('nexora.settings');

        return back()->with('success', __('admin.settings_saved'));
    }

    /* ---------------- Feature flags ---------------- */

    public function flags()
    {
        return view('admin.system.flags', [
            'flags' => FeatureFlag::orderBy('name')->get(),
            'roles' => \App\Models\Role::assignable()->get(),
            'plans' => \App\Models\Plan::orderBy('sort_order')->get(),
        ]);
    }

    public function storeFlag(Request $request)
    {
        FeatureFlag::create($request->validate([
            'key'                => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', 'unique:feature_flags,key'],
            'name'               => ['required', 'string', 'max:120'],
            'description'        => ['nullable', 'string', 'max:255'],
            'is_enabled'         => ['nullable', 'boolean'],
            'rollout_percentage' => ['required', 'integer', 'between:0,100'],
            'enabled_for_roles'  => ['nullable', 'array'],
            'enabled_for_plans'  => ['nullable', 'array'],
            'environment'        => ['required', 'in:all,local,staging,production'],
        ]));

        return back()->with('success', __('admin.flag_created'));
    }

    public function updateFlag(Request $request, FeatureFlag $flag)
    {
        $flag->update($request->validate([
            'name'               => ['required', 'string', 'max:120'],
            'description'        => ['nullable', 'string', 'max:255'],
            'is_enabled'         => ['nullable', 'boolean'],
            'rollout_percentage' => ['required', 'integer', 'between:0,100'],
            'enabled_for_roles'  => ['nullable', 'array'],
            'enabled_for_plans'  => ['nullable', 'array'],
            'environment'        => ['required', 'in:all,local,staging,production'],
        ]));

        return back()->with('success', __('admin.flag_updated', ['name' => $flag->name]));
    }

    public function toggleFlag(FeatureFlag $flag)
    {
        $flag->forceFill(['is_enabled' => ! $flag->is_enabled])->save();

        return response()->json(['key' => $flag->key, 'enabled' => $flag->is_enabled]);
    }

    /* ---------------- Announcements ---------------- */

    public function announcements()
    {
        return view('admin.system.announcements', ['announcements' => Announcement::latest()->get()]);
    }

    public function storeAnnouncement(Request $request)
    {
        Announcement::create($request->validate([
            'title'          => ['required', 'string', 'max:180'],
            'body'           => ['nullable', 'string', 'max:600'],
            'link_url'       => ['nullable', 'url'],
            'link_label'     => ['nullable', 'string', 'max:48'],
            'audience'       => ['required', 'in:all,guests,users,admins'],
            'style'          => ['required', 'in:info,success,warning,critical'],
            'is_active'      => ['nullable', 'boolean'],
            'is_dismissible' => ['nullable', 'boolean'],
            'starts_at'      => ['nullable', 'date'],
            'ends_at'        => ['nullable', 'date', 'after:starts_at'],
        ]));

        return back()->with('success', __('admin.announcement_saved'));
    }

    public function destroyAnnouncement(Announcement $announcement)
    {
        $announcement->delete();

        return back()->with('success', __('admin.announcement_deleted'));
    }

    /* ---------------- Logs & audit ---------------- */

    public function activity(Request $request)
    {
        return view('admin.system.activity', [
            'logs' => ActivityLog::with('user')
                ->when($request->query('user'), fn ($q, $u) => $q->where('user_id', $u))
                ->when($request->query('action'), fn ($q, $a) => $q->where('action', 'like', "%{$a}%"))
                ->latest()->paginate(40)->withQueryString(),
        ]);
    }

    public function audit(Request $request)
    {
        return view('admin.system.audit', [
            'logs' => AuditLog::with('user')
                ->when($request->query('model'), fn ($q, $m) => $q->where('auditable_type', 'like', "%{$m}%"))
                ->when($request->query('event'), fn ($q, $e) => $q->where('event', $e))
                ->latest()->paginate(40)->withQueryString(),
        ]);
    }

    public function security(Request $request)
    {
        return view('admin.system.security', [
            'failed'   => LoginHistory::failed()->with('user')->latest()->paginate(30),
            'summary'  => [
                'failed_24h'   => LoginHistory::failed()->where('created_at', '>=', now()->subDay())->count(),
                'locked_users' => \App\Models\User::whereNotNull('locked_until')->where('locked_until', '>', now())->count(),
                'two_factor'   => \App\Models\User::where('two_factor_enabled', true)->count(),
                'total_users'  => \App\Models\User::count(),
            ],
            'topIps'   => LoginHistory::failed()
                ->selectRaw('ip_address, COUNT(*) as attempts')
                ->where('created_at', '>=', now()->subWeek())
                ->groupBy('ip_address')->orderByDesc('attempts')->limit(10)->get(),
        ]);
    }

    public function emails(Request $request)
    {
        return view('admin.system.emails', [
            'emails' => EmailLog::with('user')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(30)->withQueryString(),
            'sms'    => SmsLog::latest()->limit(20)->get(),
        ]);
    }

    /* ---------------- Exports ---------------- */

    public function exports(Request $request)
    {
        return view('admin.system.exports', [
            'exports'   => Export::with('user')->latest()->paginate(25),
            'resources' => array_keys(ExportService::RESOURCES),
        ]);
    }

    public function createExport(Request $request)
    {
        $data = $request->validate([
            'resource' => ['required', 'string'],
            'format'   => ['required', 'in:csv,json,xlsx,pdf'],
            'from'     => ['nullable', 'date'],
            'to'       => ['nullable', 'date', 'after_or_equal:from'],
            'status'   => ['nullable', 'string'],
        ]);

        $this->exports->queue($request->user(), $data['resource'], $data['format'], $request->only(['from', 'to', 'status']));

        return back()->with('success', __('admin.export_queued'));
    }

    public function downloadExport(Request $request, Export $export)
    {
        abort_unless($export->isDownloadable(), 404);
        abort_unless($export->user_id === $request->user()->id || $request->user()->can('exports.view_all'), 403);

        return Storage::disk('exports')->download($export->file_path);
    }

    public function destroyExport(Export $export)
    {
        if ($export->file_path) {
            Storage::disk('exports')->delete($export->file_path);
        }

        $export->delete();

        return back()->with('success', __('admin.export_deleted'));
    }

    /* ---------------- Languages & translations ---------------- */

    public function languages()
    {
        return view('admin.system.languages', [
            'languages'    => Language::orderBy('sort_order')->get(),
            'translations' => Translation::orderBy('group')->orderBy('key')->paginate(50),
        ]);
    }

    public function updateLanguage(Request $request, Language $language)
    {
        $language->update($request->validate([
            'native_name' => ['required', 'string', 'max:80'],
            'direction'   => ['required', 'in:ltr,rtl'],
            'is_active'   => ['nullable', 'boolean'],
            'sort_order'  => ['nullable', 'integer'],
        ]));

        return back()->with('success', __('admin.language_updated'));
    }

    public function storeTranslation(Request $request)
    {
        $data = $request->validate([
            'locale' => ['required', 'string', 'max:5'],
            'group'  => ['required', 'string', 'max:48'],
            'key'    => ['required', 'string', 'max:180'],
            'value'  => ['required', 'string'],
        ]);

        Translation::updateOrCreate(
            ['locale' => $data['locale'], 'group' => $data['group'], 'key' => $data['key']],
            ['value' => $data['value']],
        );

        return back()->with('success', __('admin.translation_saved'));
    }

    /* ---------------- Maintenance ---------------- */

    public function maintenance()
    {
        return view('admin.system.maintenance', [
            'queue'  => ['pending' => \DB::table('jobs')->count(), 'failed' => \DB::table('failed_jobs')->count()],
            'sizes'  => [
                'users'          => \App\Models\User::count(),
                'activity_logs'  => ActivityLog::count(),
                'audit_logs'     => AuditLog::count(),
                'login_history'  => LoginHistory::count(),
                'metric_values'  => \App\Models\MetricValue::count(),
            ],
        ]);
    }

    public function runMaintenance(Request $request)
    {
        $task = $request->validate(['task' => ['required', 'in:cache,config,route,view,queue_retry,queue_flush,prune']])['task'];

        match ($task) {
            'cache'       => Artisan::call('cache:clear'),
            'config'      => Artisan::call('config:clear'),
            'route'       => Artisan::call('route:clear'),
            'view'        => Artisan::call('view:clear'),
            'queue_retry' => Artisan::call('queue:retry', ['id' => ['all']]),
            'queue_flush' => Artisan::call('queue:flush'),
            'prune'       => Artisan::call('nexora:prune-records'),
        };

        return back()->with('success', __('admin.maintenance_done', ['task' => $task]));
    }
}
