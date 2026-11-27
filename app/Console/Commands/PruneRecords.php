<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\AuditLog;
use App\Models\EmailLog;
use App\Models\Export;
use App\Models\LoginHistory;
use App\Models\MagicLink;
use App\Models\VerificationCode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneRecords extends Command
{
    protected $signature = 'nexora:prune-records';

    protected $description = 'Delete expired codes, stale logs and export files past their retention window';

    public function handle(): int
    {
        $activityDays = (int) config('nexora.security.activity_retention_days');
        $auditDays = (int) config('nexora.security.audit_retention_days');

        $counts = [
            'verification codes' => VerificationCode::where('expires_at', '<', now()->subDay())->delete(),
            'magic links'        => MagicLink::where('expires_at', '<', now()->subDay())->delete(),
            'activity logs'      => ActivityLog::where('created_at', '<', now()->subDays($activityDays))->delete(),
            'audit logs'         => AuditLog::where('created_at', '<', now()->subDays($auditDays))->delete(),
            'login history'      => LoginHistory::where('created_at', '<', now()->subDays(180))->delete(),
            'email logs'         => EmailLog::where('created_at', '<', now()->subDays(90))->delete(),
        ];

        // Expired exports lose their file as well as their row.
        $exports = 0;
        Export::expired()->chunkById(100, function ($rows) use (&$exports) {
            foreach ($rows as $export) {
                if ($export->file_path) {
                    Storage::disk('exports')->delete($export->file_path);
                }
                $export->delete();
                $exports++;
            }
        });
        $counts['exports'] = $exports;

        foreach ($counts as $label => $count) {
            $this->line(sprintf('  %-20s %d removed', $label, $count));
        }

        return self::SUCCESS;
    }
}
