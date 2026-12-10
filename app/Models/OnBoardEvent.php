<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One +1 or -1 change of the passengers on board (separate events, not a running total). */
class OnBoardEvent extends Model
{
    public const AUTO = 'auto';
    public const MANUAL = 'manual';
    public const UNDO = 'undo';

    protected $fillable = ['vehicle_id', 'delta', 'source', 'indication_id', 'client_uid', 'run_id', 'recorded_at', 'undone_at'];

    protected $casts = ['delta' => 'integer', 'recorded_at' => 'datetime', 'undone_at' => 'datetime'];
}
