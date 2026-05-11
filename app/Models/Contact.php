<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Contact extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'gender',
        'full_name',
        'email',
        'phone',
        'country',
        'city',
        'social_media',
        'subject',
        'special_requests',
        'is_read',
    ];
}
