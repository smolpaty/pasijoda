<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SusResponse extends Model
{
    protected $fillable = ['respondent_type', 'user_id', 'answers', 'score'];

    protected $casts = ['answers' => 'array', 'score' => 'float'];
}
