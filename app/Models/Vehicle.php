<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $fillable = [
        'plate', 'name', 'capacity', 'on_board',
        'lat', 'lng', 'accuracy_m', 'route_pos_m', 'position_at',
//12102026 start pat (lines)
        'line', 'anchor_lat', 'anchor_lng',
//12102026 end pat
    ];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float',
        'route_pos_m' => 'float', 'position_at' => 'datetime',
        'capacity' => 'integer', 'on_board' => 'integer',
//12102026 start pat (lines)
        'line' => 'integer', 'anchor_lat' => 'float', 'anchor_lng' => 'float',
//12102026 end pat
    ];

    /** Remaining capacity c_rem = capacity - passengers on board. */
    public function remaining(): int
    {
        return max(0, $this->capacity - $this->on_board);
    }
}
