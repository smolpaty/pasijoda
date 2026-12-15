<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_PASSENGER = 'passenger';
    public const ROLE_DRIVER = 'driver';
    public const ROLE_ADMIN = 'admin';

    protected $fillable = ['name', 'email', 'password', 'role', 'vehicle_id', 'approved'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['email_verified_at' => 'datetime', 'approved' => 'boolean'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function isDriver(): bool
    {
        return $this->role === self::ROLE_DRIVER;
    }

    //12102026 start pat Plate Assign
    /** True while this driver's jeepney has a test run that has not ended. */
    public function hasOpenRun(): bool
    {
        return $this->vehicle_id && Run::activeFor((int) $this->vehicle_id) !== null;
    }
    //12102026 end pat

    /** A driver may send positions only when the admin approved the account and a jeepney is assigned. */
    public function canDrive(): bool
    {
        return $this->isDriver() && $this->approved && $this->vehicle_id !== null;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
