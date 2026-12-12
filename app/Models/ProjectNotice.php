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
        'image',
        'is_pinned',
        'author_name',
        'author_role',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
    ];

    protected $appends = [
        'author',
    ];

    public function getAuthorAttribute(): array
    {
        return [
            'name' => $this->author_name ?: 'The Premium Homes Management',
            'role' => $this->author_role ?: 'Management',
        ];
    }

    public function views()
    {
        return $this->hasMany(ProjectNoticeView::class);
    }

    public function reactions()
    {
        return $this->hasMany(ProjectNoticeReaction::class);
    }
}
