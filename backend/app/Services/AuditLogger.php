<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes a row to audit_logs for important changes.
 * Passwords and tokens are never stored.
 */
class AuditLogger
{
    private const HIDDEN = ['password', 'remember_token'];

    public static function log(string $action, Model|string $subject, ?array $old = null, ?array $new = null): void
    {
        $request = request();

        AuditLog::create([
            'user_id' => $request?->user()?->id,
            'action' => $action,
            'auditable_type' => $subject instanceof Model ? class_basename($subject) : $subject,
            'auditable_id' => $subject instanceof Model ? $subject->getKey() : null,
            'old_values' => $old ? self::clean($old) : null,
            'new_values' => $new ? self::clean($new) : null,
            'ip_address' => $request?->ip(),
        ]);
    }

    /** Log what changed on a model that was just saved. */
    public static function changes(string $action, Model $model): void
    {
        $changes = $model->getChanges();
        unset($changes['updated_at']);
        if (! $changes) {
            return;
        }
        $old = array_intersect_key($model->getOriginal(), $changes);
        self::log($action, $model, $old, $changes);
    }

    private static function clean(array $values): array
    {
        foreach (self::HIDDEN as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '***';
            }
        }

        return $values;
    }
}
