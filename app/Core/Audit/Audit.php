<?php

namespace App\Core\Audit;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Service pencatatan audit trail (PRD §10.15).
 * Secret (password, token, cookie) otomatis disaring dari properties.
 */
class Audit
{
    /** Field yang tidak boleh masuk audit log. */
    private const SECRET_KEYS = [
        'password', 'password_confirmation', 'token', 'remember_token',
        'api_token', 'secret', 'cookie', 'authorization',
    ];

    public static function log(
        string $action,
        ?\Illuminate\Database\Eloquent\Model $subject = null,
        array $properties = [],
        string $moduleSlug = 'core',
    ): void {
        $request = request();

        AuditLog::create([
            'user_id' => auth()->id(),
            'module_slug' => $moduleSlug,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'properties' => self::sanitize($properties),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 256) : null,
            'created_at' => now(),
        ]);

        // Bersihkan log yang lebih dari 7 hari secara berkala
        if (random_int(1, 50) === 1) {
            AuditLog::where('created_at', '<', now()->subDays(7))->delete();
        }
    }

    private static function sanitize(array $properties): array
    {
        $clean = Arr::except(array: $properties, keys: self::SECRET_KEYS);

        // Saring juga di dalam array bersarang (mis. properties['data']['password'])
        array_walk_recursive($clean, function (&$value, $key) {
            if (in_array(strtolower((string) $key), self::SECRET_KEYS, true)) {
                $value = '***';
            }
        });

        return $clean;
    }
}
