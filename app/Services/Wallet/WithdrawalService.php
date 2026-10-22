<?php

namespace App\Services\Wallet;

use App\Exceptions\BusinessException;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;

/**
 * Chủ khách sạn yêu cầu rút tiền từ số dư khả dụng của ví khách sạn.
 */
class WithdrawalService
{
    public const MIN_AMOUNT = 10000;

    public function __construct(private readonly WalletService $wallets)
    {
    }

    public function hotelWallet(User $owner): ?Wallet
    {
        return Wallet::where('user_id', $owner->id)->where('type', Wallet::TYPE_HOTEL)->first();
    }

    /**
     * Trừ số dư và tạo giao dịch chi trả ở trạng thái chờ xử lý.
     * Số dư được khoá dòng (lockForUpdate) để hai yêu cầu đồng thời không rút quá số dư.
     *
     * @throws BusinessException khi không có ví, số tiền dưới mức tối thiểu hoặc vượt số dư.
     */
    public function request(User $owner, float $amount): Transaction
    {
        return DB::transaction(function () use ($owner, $amount) {
            $wallet = Wallet::where('user_id', $owner->id)
                ->where('type', Wallet::TYPE_HOTEL)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                throw new BusinessException('Không tìm thấy ví khách sạn.');
            }

            if ($amount < self::MIN_AMOUNT) {
                throw new BusinessException('Số tiền rút tối thiểu là 10.000đ');
            }

            if ($amount > (float) $wallet->balance) {
                throw new BusinessException('Số tiền rút không được vượt quá số dư khả dụng.');
            }

            $this->wallets->withdraw($wallet, $amount);

            return Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_PAYOUT,
                'status' => Transaction::STATUS_PENDING,
                'reference_code' => 'WITHDRAW-'.strtoupper(uniqid()),
                'net_amount' => $amount,
                'direction' => 'out',
                'currency' => 'VND',
            ]);
        });
    }
}
