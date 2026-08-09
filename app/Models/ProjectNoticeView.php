<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectNoticeView extends Model
{
    protected $fillable = [
        'project_notice_id',
        'user_id',
        'ip_address'
    ];
}
