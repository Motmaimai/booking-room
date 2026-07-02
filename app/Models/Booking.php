<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Booking extends Model
{
    use HasUlids;

    const STATUS_PENDING     = 'pending';
    const STATUS_CONFIRMED   = 'confirmed';
    const STATUS_CHECKED_IN  = 'checked_in';
    const STATUS_CHECKED_OUT = 'checked_out';
    const STATUS_CANCELLED   = 'cancelled';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'hotel_id',
        'room_type_id',
        'user_id',
        'booking_code',
        'customer_name',
        'customer_phone',
        'customer_email',
        'check_in_date',
        'check_out_date',
        'adults',
        'children',
        'rooms',
        'total_price',
        'status',
        'note',
        'payment_method',
        'subtotal',
        'tax_amount',
        'platform_fee',
        'hotel_amount',
        'paid_at',
        'checked_in_at',
        'checked_out_at',
        'escrow_released_at'
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'total_price' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public static function getStatus(): array
    {
        return [
            self::STATUS_PENDING     => 'Chờ xác nhận',
            self::STATUS_CONFIRMED   => 'Đã xác nhận',
            self::STATUS_CHECKED_IN  => 'Đã nhận phòng (Check-in)',
            self::STATUS_CHECKED_OUT => 'Đã trả phòng (Check-out)',
            self::STATUS_CANCELLED   => 'Đã hủy đơn',
        ];
    }

    public function getStatusTitleAttribute(): string
    {
        return self::getStatus()[$this->status] ?? ucfirst($this->status);
    }

    public function hotel()
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function getTotalNightsAttribute(): int
    {
        return $this->check_in_date
            ->diffInDays($this->check_out_date);
    }

    public function getVietQrUrlAttribute()
    {
        return "https://img.vietqr.io/image/" .
            settings()->bank_name . "-" .
            settings()->bank_account_number . "-vietqr_logo.png?" .
            http_build_query([
                'amount'      => round($this->total_price),
                'addInfo'     => $this->booking_code,
                'accountName' => settings()->bank_account_name,
                'template'    => 'compact'
            ]);
    }
}
