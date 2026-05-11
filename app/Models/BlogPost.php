<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class BlogPost extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'blog_author_id',
        'blog_category_id',
        'title',
        'slug',
        'excerpt',
        'banner',
        'content',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'published_at'
    ];

    protected $casts = [
        'published_at' => 'date',
    ];

    public function blogAuthor()
    {
        return $this->belongsTo(BlogAuthor::class);
    }

    public function blogCategory()
    {
        return $this->belongsTo(BlogCategory::class);
    }
}
