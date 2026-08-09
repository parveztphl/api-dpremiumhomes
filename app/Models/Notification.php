<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'type', 'title', 'message', 'image', 'link', 'requires_auth',
    ];

    protected $casts = [
        'requires_auth' => 'boolean',
        'created_at' => 'datetime',
    ];
}
