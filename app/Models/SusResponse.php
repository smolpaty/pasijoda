<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SusResponse extends Model
{
    protected $fillable = ['respondent_type', 'user_id', 'answers', 'score', 'device_token', 'excluded'];

    protected $casts = ['answers' => 'array', 'score' => 'float', 'excluded' => 'boolean'];

    /** Responses that count in the means (the admin can exclude test or duplicate answers). */
    public function scopeCounted($query)
    {
        return $query->where('excluded', false);
    }
}
