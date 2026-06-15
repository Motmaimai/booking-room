<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Wallet extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'balance', 'frozen_balance', 'type'];

    // Khai báo các loại ví
    const TYPE_CUSTOMER = 'customer';
    const TYPE_HOTEL    = 'hotel';
    const TYPE_ADMIN    = 'admin';

    /**
     * Helper để lấy danh sách các loại ví (hữu ích cho dropdown hoặc validation)
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_CUSTOMER,
            self::TYPE_HOTEL,
            self::TYPE_ADMIN,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
