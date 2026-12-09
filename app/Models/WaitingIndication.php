<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitingIndication extends Model
{
    public const ACTIVE = 'active';
    public const CANCELLED = 'cancelled';
    public const PICKED_UP = 'picked_up';
    public const EXPIRED = 'expired';

    protected $fillable = [
        'user_id', 'guest_token', 'lat', 'lng', 'accuracy_m', 'route_pos_m',
        'off_route_m', 'status', 'vehicle_id', 'client_time', 'last_seen_at',
        'closed_at', 'closed_reason',
//12102026 start pat (lines)
        'line',
//12102026 end pat
    ];

//12102026 start pat (new spot)
    /** Not stored: the phone reported a spot far from the pin and has not confirmed the move. */
    public bool $needsMove = false;
//12102026 end pat

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float',
        'route_pos_m' => 'float', 'off_route_m' => 'float', 'line' => 'integer',
        'client_time' => 'datetime', 'last_seen_at' => 'datetime', 'closed_at' => 'datetime',
    ];

    /** Active now: status active AND refreshed within the activity window (checked on every read). */
    public function scopeActive($query)
    {
        $cutoff = now()->subSeconds((int) round(\App\Models\Setting::val('activity_window_min') * 60));
        return $query->where('status', self::ACTIVE)->where('last_seen_at', '>=', $cutoff);
    }

    /** Status still 'active' in the table, even if the window has lapsed (cleanup and owner lookups). */
    public function scopeOpen($query)
    {
        return $query->where('status', self::ACTIVE);
    }
}
