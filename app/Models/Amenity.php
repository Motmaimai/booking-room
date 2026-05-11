<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Amenity extends Model
{
    use HasUlids;

     protected $fillable = [
        'name',
        'icon'
    ];

}
