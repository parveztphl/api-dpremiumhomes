<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AboutSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'hero_image',
        'stats_clients',
        'stats_rating',
        'stats_satisfaction',
        'stats_projects',
    ];
}
