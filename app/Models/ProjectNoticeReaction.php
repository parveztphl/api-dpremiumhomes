<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectNoticeReaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_notice_id',
        'user_id',
        'reaction_type'
    ];

    public function notice()
    {
        return $this->belongsTo(ProjectNotice::class, 'project_notice_id');
    }
}