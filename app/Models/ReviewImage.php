<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class ReviewImage extends Model
{
    use HasUlids;

    protected $fillable = ['review_id', 'image'];

    public function review()
    {
        return $this->belongsTo(Review::class);
    }
}
