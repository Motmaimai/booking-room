<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Province extends Model
{
    use HasFactory, HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['slug'];

    public function translations()
    {
        return $this->hasMany(ProvinceTranslation::class);
    }

    public function getNameAttribute()
    {
        $locale = auth()->user()->locale ?? app()->getLocale();

        $translation = $this->translations->where('locale', $locale)->first();

        if (!$translation) {
            $translation = $this->translations->where('locale', 'vi')->first();
        }

        return $translation ? $translation->name : $this->slug;
    }

    public function places()
    {
        return $this->hasMany(Place::class, 'province_id');
    }
}
