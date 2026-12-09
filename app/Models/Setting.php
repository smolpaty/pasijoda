<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'name';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['name', 'value'];

    /** Keys the admin may change; defaults live in config/pickup.php. */
    public const KEYS = [
        'tau_m', 'sync_interval_s', 'activity_window_min', 'distance_threshold_m',
        'lookahead_m', 'avg_stop_seconds', 'assumed_speed_kmh', 'stale_after_s',
        'guest_retention_days',
    ];

    public static function isLocked(): bool
    {
        return static::val('settings_locked') >= 1;
    }

    public static function setLocked(bool $locked): void
    {
        static::updateOrCreate(['name' => 'settings_locked'], ['value' => $locked ? '1' : '0']);
    }

    public static function val(string $name): float
    {
        $row = static::find($name);
        if ($row && $row->value !== null && $row->value !== '') {
            return (float) $row->value;
        }
        return (float) config('pickup.' . $name);
    }
}
