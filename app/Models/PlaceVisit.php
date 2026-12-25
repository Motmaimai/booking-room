<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một con dấu "Tôi đã đến đây" (xác nhận bằng GPS) trong sổ lưu bút của địa điểm.
 */
class PlaceVisit extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'place_id', 'note', 'distance_m'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
