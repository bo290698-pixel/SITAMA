<?php

namespace App\Core\Security;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class IpBlacklist extends Model
{
    public const CACHE_KEY = 'sitama.ip_blacklist';

    protected $table = 'ip_blacklists';

    protected $fillable = [
        'ip_address',
        'reason',
        'blocked_by',
    ];

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public static function isBlocked(?string $ip): bool
    {
        if (! $ip) {
            return false;
        }

        $ips = Cache::remember(self::CACHE_KEY, 300, function () {
            try {
                return static::query()->pluck('ip_address')->all();
            } catch (\Throwable $e) {
                return [];
            }
        });

        return in_array($ip, $ips, true);
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
