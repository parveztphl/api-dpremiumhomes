<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Blog extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'title2', 'title3', 'title4', 'title5',
        'title6', 'title7', 'title8', 'title9', 'title10',
        'slug', 'category', 'author', 'date', 'image',
        'metaTitle', 'metaDescription',
        'excerpt', 'excerpt2', 'excerpt3', 'excerpt4', 'excerpt5',
        'excerpt6', 'excerpt7', 'excerpt8', 'excerpt9', 'excerpt10',
        'description', 'content',
        'comments', 'readTime', 'keywords',
    ];
}

