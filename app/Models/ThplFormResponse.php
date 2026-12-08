<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThplFormResponse extends Model
{
    protected $fillable = [
        'thpl_form_id',
        'data_json',
        'is_exported',
    ];

    protected $casts = [
        'data_json' => 'array',
        'is_exported' => 'boolean',
    ];

    public function form()
    {
        return $this->belongsTo(ThplForm::class, 'thpl_form_id');
    }
}
