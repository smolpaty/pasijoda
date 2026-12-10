<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StopLog extends Model
{
    protected $fillable = [
        'vehicle_id', 'driver_id', 'lat', 'lng', 'accuracy_m', 'route_pos_m', 'line', 'in_terminal',
        'stop_type', 'boarded_count', 'alighted_count', 'active_at_start', 'nearest_indication_m',
        'is_zero_demand', 'recommendation_at_start', 'run_id', 'scenario_code', 'needs_review',
        'source', 'client_uid', 'started_at', 'ended_at', 'duration_s', 'picked_up_count',
    ];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float', 'route_pos_m' => 'float',
        'nearest_indication_m' => 'float', 'line' => 'integer',
        'is_zero_demand' => 'boolean', 'in_terminal' => 'boolean', 'needs_review' => 'boolean',
        'started_at' => 'datetime', 'ended_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(Run::class);
    }
}
