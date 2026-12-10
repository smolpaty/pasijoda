<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An observer's note of a real stop, used to calibrate stop detection. */
class ObserverNote extends Model
{
    protected $fillable = ['run_id', 'vehicle_id', 'noted_at', 'note'];

    protected $casts = ['noted_at' => 'datetime'];
}
