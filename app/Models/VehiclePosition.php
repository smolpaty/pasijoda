<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** History of jeepney GPS fixes (about one per second while the driver page is open). */
class VehiclePosition extends Model
{
    public $timestamps = false;

    protected $fillable = ['vehicle_id', 'lat', 'lng', 'accuracy_m', 'speed_ms', 'line', 'route_pos_m', 'run_id', 'recorded_at'];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float', 'speed_ms' => 'float',
        'route_pos_m' => 'float', 'line' => 'integer', 'recorded_at' => 'datetime',
    ];
}
