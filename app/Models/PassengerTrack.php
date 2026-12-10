<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Short-lived position track of a waiting passenger, used to decide the pickup. */
class PassengerTrack extends Model
{
    public $timestamps = false;

    protected $fillable = ['indication_id', 'lat', 'lng', 'accuracy_m', 'route_pos_m', 'recorded_at'];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float', 'route_pos_m' => 'float', 'recorded_at' => 'datetime',
    ];
}
