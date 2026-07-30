<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasUlids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'title',
        'content',
        'icon',
        'type',
        'action_url',
        'read_at',
        'emailed_at'
    ];

    /**
     * Định nghĩa các hằng số phân loại màu sắc loại thông báo
     */
    const TYPE_INFO    = 'info';
    const TYPE_SUCCESS = 'success';
    const TYPE_WARNING = 'warning';
    const TYPE_DANGER  = 'danger';

    public static function getTypes(): array
    {
        return [
            self::TYPE_INFO    => 'Hệ thống (Info)',
            self::TYPE_SUCCESS => 'Chúc mừng (Success)',
            self::TYPE_WARNING => 'Cảnh báo (Warning)',
            self::TYPE_DANGER  => 'Khẩn cấp (Danger)',
        ];
    }

    /**
     * Mối quan hệ tới User nhận thông báo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
