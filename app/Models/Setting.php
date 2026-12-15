<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'name';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['name', 'value'];

    /** Numeric keys the admin may change; defaults live in config/pickup.php. */
    public const KEYS = [
        'distance_threshold_m', 'activity_window_min', 'lookahead_m', 'avg_stop_seconds',
        'tau_m', 'sync_interval_s', 'assumed_speed_kmh', 'stale_after_s', 'gps_max_accuracy_m',
        'detection_radius_m', 'terminal_radius_m',
        'stop_slow_speed_ms', 'stop_move_m', 'stop_window_s', 'stop_min_s', 'stop_resume_m',
        'manual_plus_window_s',
        'moved_away_speed_ms', 'moved_away_m', 'moved_away_readings',
        'travel_together_m', 'travel_together_confirm_s', 'travel_together_window_s',
        'ask_board_after_s', 'new_spot_m', 'direction_min_move_m', 'direction_window_s',
        'track_retention_min', 'guest_retention_days', 'position_retention_days',
    ];

    /** Read once per request (settings were read from the database on every call before). */
    private static ?array $cache = null;

    private static function loadAll(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = static::query()->pluck('value', 'name')->all();
            } catch (\Throwable $e) {
                return []; // table not created yet (during migration)
            }
        }
        return self::$cache;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    public static function val(string $name): float
    {
        $v = self::loadAll()[$name] ?? null;
        if ($v !== null && $v !== '') {
            return (float) $v;
        }
        return (float) config('pickup.' . $name);
    }

    public static function str(string $name, ?string $default = null): ?string
    {
        $v = self::loadAll()[$name] ?? null;
        return ($v === null || $v === '') ? $default : (string) $v;
    }

    public static function put(string $name, string $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => $value]);
        self::flush();
    }

    /** Settings lock: on once the formal evaluation starts (Decided, Q10). */
    public static function locked(): bool
    {
        return (int) (self::loadAll()['settings_locked'] ?? 0) === 1;
    }
}
