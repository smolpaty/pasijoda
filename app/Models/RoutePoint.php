<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoutePoint extends Model
{
    protected $fillable = ['line', 'seq', 'lat', 'lng', 'cum_m'];

    protected $casts = ['line' => 'integer', 'lat' => 'float', 'lng' => 'float', 'cum_m' => 'float'];
}
