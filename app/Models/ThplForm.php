<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThplForm extends Model
{
    protected $fillable = [
        'form_user_id',
        'campaign_name',
        'description',
        'header_image',
        'slug',
        'fields_json',
    ];

    protected $casts = [
        'fields_json' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(FormUser::class, 'form_user_id');
    }

    public function responses()
    {
        return $this->hasMany(ThplFormResponse::class, 'thpl_form_id');
    }
}
