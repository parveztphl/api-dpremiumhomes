<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectNotice extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'image'
    ];

    public function views()
    {
        return $this->hasMany(ProjectNoticeView::class);
    }

    public function reactions()
    {
        return $this->hasMany(ProjectNoticeReaction::class);
    }
}
