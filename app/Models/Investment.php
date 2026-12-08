<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Investment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_number',
        'email',
        'address',
        'social_link',
        'timeline',
        'investment_interest',
        'contact_method',
        'discussion_availability',
        'terms_agreement',
    ];

    protected $casts = [
        'terms_agreement' => 'boolean',
    ];
}