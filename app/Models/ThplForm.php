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

    protected $appends = [
        'header_image_url',
    ];

    public function getHeaderImageUrlAttribute()
    {
        if (empty($this->header_image)) {
            return null;
        }

        $image = $this->header_image;
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            if (str_contains($image, 'dpremiumhomes.com/storage/') && !str_contains($image, 'api.dpremiumhomes.com')) {
                return str_replace('dpremiumhomes.com/storage/', 'api.dpremiumhomes.com/storage/', $image);
            }
            return $image;
        }

        $cleanPath = ltrim($image, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }

        $host = request()->getHost();
        if (str_contains($host, 'dpremiumhomes.com')) {
            return 'https://api.dpremiumhomes.com/storage/' . $cleanPath;
        }

        return asset('storage/' . $cleanPath);
    }

    public function user()
    {
        return $this->belongsTo(FormUser::class, 'form_user_id');
    }

    public function responses()
    {
        return $this->hasMany(ThplFormResponse::class, 'thpl_form_id');
    }
}
