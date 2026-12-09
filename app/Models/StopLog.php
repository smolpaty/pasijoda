<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StopLog extends Model
{
    protected $fillable = [
        'vehicle_id', 'driver_id', 'lat', 'lng', 'route_pos_m', 'active_at_start',
        'is_zero_demand', 'started_at', 'ended_at', 'duration_s', 'picked_up_count',
//12102026 start pat (auto stops)
        'line', 'type', 'in_terminal', 'nearest_m',
//12102026 end pat
    ];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'route_pos_m' => 'float',
        'is_zero_demand' => 'boolean', 'started_at' => 'datetime', 'ended_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
