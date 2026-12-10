<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One test trip. mode: advice (driver sees STOP/CONTINUE) or record (advice hidden, system only records). */
class Run extends Model
{
    public const ADVICE = 'advice';
    public const RECORD = 'record';

    protected $fillable = ['vehicle_id', 'mode', 'trip_no', 'notes', 'started_at', 'ended_at'];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime', 'trip_no' => 'integer'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(ScenarioMark::class);
    }

    public static function activeFor(int $vehicleId): ?self
    {
        return static::where('vehicle_id', $vehicleId)->whereNull('ended_at')->latest('started_at')->first();
    }
}
