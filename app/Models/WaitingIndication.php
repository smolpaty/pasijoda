<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaitingIndication extends Model
{
    public const ACTIVE = 'active';
    public const CANCELLED = 'cancelled';
    public const PICKED_UP = 'picked_up';
    public const EXPIRED = 'expired';

    protected $fillable = [
        'user_id', 'guest_token', 'lat', 'lng', 'accuracy_m', 'route_pos_m',
        'off_route_m', 'status', 'vehicle_id', 'client_time', 'last_seen_at',
        'line', 'closed_at', 'closed_reason', 'closed_confidence', 'closed_signals',
        'prompted_at', 'active_owner',
    ];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float', 'accuracy_m' => 'float',
        'route_pos_m' => 'float', 'off_route_m' => 'float', 'line' => 'integer',
        'client_time' => 'datetime', 'last_seen_at' => 'datetime',
        'closed_at' => 'datetime', 'prompted_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', self::ACTIVE);
    }

    /** Indications that were active at time t0: created by then and not closed before it (PLAN 6.2). */
    public function scopeActiveAt($query, Carbon $t0)
    {
        return $query->where('created_at', '<=', $t0)
            ->where(function ($q) use ($t0) {
                $q->whereNull('closed_at')->orWhere('closed_at', '>', $t0);
            });
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(PassengerTrack::class, 'indication_id');
    }

    /** Close this indication and free the owner for a new one. */
    public function closeAs(string $status, string $reason, Carbon $at, ?string $confidence = null, ?string $signals = null, ?int $vehicleId = null): void
    {
        $this->forceFill([
            'status' => $status,
            'closed_at' => $at,
            'closed_reason' => $reason,
            'closed_confidence' => $confidence,
            'closed_signals' => $signals,
            'vehicle_id' => $vehicleId ?? $this->vehicle_id,
            'active_owner' => null,
        ])->save();
    }

    public static function ownerKey(?int $userId, ?string $guest): string
    {
        return $userId ? 'u:' . $userId : 'g:' . $guest;
    }
}
