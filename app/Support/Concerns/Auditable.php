<?php

namespace App\Support\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records a before/after snapshot on every create, update, delete and restore
 * of the model. Attributes listed in $auditExclude never reach the log.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => $model->writeAudit('created', [], $model->auditAttributes($model->getAttributes())));

        static::updated(function (Model $model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if ($changes === []) {
                return;
            }

            $model->writeAudit(
                'updated',
                $model->auditAttributes(array_intersect_key($model->getOriginal(), $changes)),
                $model->auditAttributes($changes)
            );
        });

        static::deleted(fn (Model $model) => $model->writeAudit('deleted', $model->auditAttributes($model->getOriginal()), []));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn (Model $model) => $model->writeAudit('restored', [], $model->auditAttributes($model->getAttributes())));
        }
    }

    public function writeAudit(string $event, array $old, array $new): void
    {
        if (app()->runningInConsole() && ! app()->environment('testing') && config('nexora.security.audit_console', false) === false) {
            // Seeders and maintenance commands would otherwise flood the log.
            if (! app()->bound('audit.force')) {
                return;
            }
        }

        AuditLog::create([
            'user_id'        => auth()->id(),
            'event'          => $event,
            'auditable_type' => static::class,
            'auditable_id'   => $this->getKey(),
            'old_values'     => $old,
            'new_values'     => $new,
            'ip_address'     => request()->ip(),
            'user_agent'     => substr((string) request()->userAgent(), 0, 500),
        ]);
    }

    protected function auditAttributes(array $attributes): array
    {
        $exclude = array_merge(
            ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'credentials', 'secret'],
            property_exists($this, 'auditExclude') ? $this->auditExclude : []
        );

        return collect($attributes)->except($exclude)->all();
    }

    public function audits()
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest();
    }
}
