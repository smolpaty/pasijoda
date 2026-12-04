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
    ];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float',
        'route_pos_m' => 'float', 'off_route_m' => 'float',
        'client_time' => 'datetime', 'last_seen_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', self::ACTIVE);
    }
}
