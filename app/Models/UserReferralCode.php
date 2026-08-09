<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserReferralCode extends Model
{
    protected $table = 'user_referral_codes';

    protected $fillable = [
        'user_id',
        'referral_code',
    ];
}
