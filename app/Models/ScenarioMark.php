<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A researcher's start and end tap that tags a stretch of a trip with S1..S5. */
class ScenarioMark extends Model
{
    protected $fillable = ['run_id', 'code', 'started_at', 'ended_at'];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime'];
}
