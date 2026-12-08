<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'profession',
        'phone',
        'visiting_hour',
        'booking_time',
        'area',
    ];

    
}