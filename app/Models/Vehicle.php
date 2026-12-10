<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $fillable = [
        'plate', 'name', 'capacity', 'on_board',
        'lat', 'lng', 'accuracy_m', 'route_pos_m', 'line', 'on_route', 'position_at',
    ];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float',
        'route_pos_m' => 'float', 'position_at' => 'datetime',
        'capacity' => 'integer', 'on_board' => 'integer', 'line' => 'integer', 'on_route' => 'boolean',
    ];

    /** Remaining capacity c_rem = capacity - passengers on board. */
    public function remaining(): int
    {
        return max(0, $this->capacity - $this->on_board);
    }
}
