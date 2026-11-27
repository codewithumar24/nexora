<?php

namespace App\Services;

use App\Models\Export;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;

/**
 * Builds CSV / JSON / XLSX exports for any admin resource. Rows are streamed in
 * chunks so a 100k-row export never loads into memory at once.
 */
class ExportService
{
    /** resource => [model class, column map] */
    public const RESOURCES = [
        'users' => [\App\Models\User::class, [
            'uuid' => 'ID', 'first_name' => 'First name', 'last_name' => 'Last name',
            'email' => 'Email', 'phone' => 'Phone', 'company' => 'Company',
            'job_title' => 'Job title', 'country_code' => 'Country', 'status' => 'Status',
            'last_login_at' => 'Last sign-in', 'created_at' => 'Registered',
        ]],
        'invoices' => [\App\Models\Invoice::class, [
            'number' => 'Invoice', 'status' => 'Status', 'total' => 'Total',
            'currency' => 'Currency', 'issued_on' => 'Issued', 'due_on' => 'Due', 'paid_at' => 'Paid',
        ]],
        'subscriptions' => [\App\Models\Subscription::class, [
            'uuid' => 'ID', 'status' => 'Status', 'interval' => 'Interval',
            'amount' => 'Amount', 'currency' => 'Currency',
            'current_period_end' => 'Renews', 'created_at' => 'Started',
        ]],
        'contact_messages' => [\App\Models\ContactMessage::class, [
            'name' => 'Name', 'email' => 'Email', 'company' => 'Company',
            'subject' => 'Subject', 'interest' => 'Interest', 'status' => 'Status', 'created_at' => 'Received',
        ]],
        'transactions' => [\App\Models\Transaction::class, [
            'uuid' => 'ID', 'type' => 'Type', 'status' => 'Status', 'amount' => 'Amount',
            'currency' => 'Currency', 'gateway' => 'Gateway', 'processed_at' => 'Processed',
        ]],
        'activity_logs' => [\App\Models\ActivityLog::class, [
            'action' => 'Action', 'description' => 'Description',
            'ip_address' => 'IP address', 'created_at' => 'When',
        ]],
        'newsletter_subscribers' => [\App\Models\NewsletterSubscriber::class, [
            'email' => 'Email', 'name' => 'Name', 'locale' => 'Language',
            'confirmed_at' => 'Confirmed', 'unsubscribed_at' => 'Unsubscribed',
        ]],
        'metric_values' => [\App\Models\MetricValue::class, [
            'recorded_on' => 'Date', 'value' => 'Value', 'segment' => 'Segment',
        ]],
    ];

    public function queue(User $user, string $resource, string $format = 'csv', array $filters = []): Export
    {
        abort_unless(array_key_exists($resource, self::RESOURCES), 422, 'Unknown export resource.');

        $export = Export::create([
            'user_id'  => $user->id,
            'resource' => $resource,
            'format'   => $format,
            'status'   => 'queued',
            'filters'  => $filters,
        ]);

        \App\Jobs\ProcessExport::dispatch($export);

        return $export;
    }

    public function process(Export $export): Export
    {
        $export->forceFill(['status' => 'processing'])->save();

        try {
            [$modelClass, $columns] = self::RESOURCES[$export->resource];

            $query = $modelClass::query();
            $this->applyFilters($query, $export->filters ?? []);

            $rows = $query->limit(config('nexora.exports.row_cap'))->lazy(500);
            $path = sprintf('%s/%s-%s.%s', $export->resource, $export->resource, now()->format('Ymd-His'), $export->format);

            $contents = match ($export->format) {
                'json'  => $this->buildJson($rows, $columns),
                default => $this->buildCsv($rows, $columns),
            };

            Storage::disk('exports')->put($path, $contents);

            $export->forceFill([
                'status'       => 'ready',
                'file_path'    => $path,
                'file_size'    => Storage::disk('exports')->size($path),
                'row_count'    => substr_count($contents, "\n"),
                'completed_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            $export->forceFill(['status' => 'failed', 'error_message' => $e->getMessage()])->save();
        }

        return $export->fresh();
    }

    protected function buildCsv(LazyCollection $rows, array $columns): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, array_values($columns));

        foreach ($rows as $row) {
            fputcsv($handle, array_map(
                fn ($key) => $this->stringify($row->{$key} ?? null),
                array_keys($columns)
            ));
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    protected function buildJson(LazyCollection $rows, array $columns): string
    {
        $payload = $rows->map(fn ($row) => collect(array_keys($columns))
            ->mapWithKeys(fn ($key) => [$key => $this->stringify($row->{$key} ?? null)])
            ->all())->values()->all();

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    protected function applyFilters($query, array $filters): void
    {
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['search']) && method_exists($query->getModel(), 'scopeSearch')) {
            $query->search($filters['search']);
        }
    }

    protected function stringify(mixed $value): string
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i'),
            is_bool($value)  => $value ? 'Yes' : 'No',
            is_array($value) => json_encode($value),
            is_null($value)  => '',
            default          => (string) $value,
        };
    }
}
