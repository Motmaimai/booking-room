<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Transaction extends Model
{
    use HasUlids;

    const TYPE_DEPOSIT      = 'deposit';       // Khách nạp/thanh toán tiền
    const TYPE_PAYOUT       = 'payout';        // Nền tảng chi trả cho khách sạn (đã trừ phí)
    const TYPE_REFUND       = 'refund';        // Hoàn tiền cho khách hàng
    const TYPE_DEBIT_FROZEN = 'debit_frozen';  // Trừ tiền ví khách sang trạng thái ký quỹ
    const TYPE_CREDIT_FROZEN= 'credit_frozen'; // Cộng tiền vào ví khách sạn trạng thái chờ
    const TYPE_PLATFORM_FEE = 'platform_fee';  // Ghi nhận doanh thu phí nền tảng

    const STATUS_PENDING    = 'pending';    // Đang chờ xử lý
    const STATUS_SUCCESS    = 'success';    // Thành công
    const STATUS_FAILED     = 'failed';     // Đã hủy/Thất bại

    protected $fillable = [
        'booking_id',
        'wallet_id',
        'type',
        'status',
        'reference_code',
        'gross_amount',
        'fee_amount',
        'net_amount',
        'commission_rate',
        'commission_amount',
        'vat_rate',
        'vat_amount',
        'direction',
        'currency',
        'payment_method',
        'external_transaction_id',
        'parent_transaction_id',
        'metadata',
    ];

    /**
     * Một giao dịch thuộc về một booking (nếu là giao dịch liên quan đến đơn hàng)
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Một giao dịch thuộc về một ví (nơi tiền được trừ hoặc cộng vào)
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Lấy danh sách các nhãn (label) cho loại giao dịch
     */
    public static function getTypeLabels(): array
    {
        return [
            self::TYPE_DEPOSIT      => 'Nạp tiền',
            self::TYPE_PAYOUT       => 'Chi trả',
            self::TYPE_REFUND       => 'Hoàn tiền',
            self::TYPE_DEBIT_FROZEN => 'Trừ ký quỹ',
            self::TYPE_CREDIT_FROZEN=> 'Cộng ký quỹ',
            self::TYPE_PLATFORM_FEE => 'Phí nền tảng',
        ];
    }

    /**
     * Lấy nhãn của một loại giao dịch cụ thể
     */
    public static function getTypeLabel(string $type): string
    {
        return self::getTypeLabels()[$type] ?? 'Khác';
    }

    /**
     * Lấy danh sách nhãn cho trạng thái giao dịch
     */
    public static function getStatusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Đang chờ xử lý',
            self::STATUS_SUCCESS => 'Thành công',
            self::STATUS_FAILED  => 'Thất bại / Đã hủy',
        ];
    }

    /**
     * Lấy nhãn của một trạng thái cụ thể
     */
    public static function getStatusLabel(string $status): string
    {
        return self::getStatusLabels()[$status] ?? 'Không xác định';
    }
}
