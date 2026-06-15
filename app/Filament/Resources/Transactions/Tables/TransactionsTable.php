<?php

namespace App\Filament\Resources\Transactions\Tables;

use App\Models\Transaction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn; // Trong v3/v5 dùng TextColumn với badge()
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\DateRangeFilter;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Colors\Color;

class TransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('wallet.user.name')
                    ->label('Khách hàng')
                    ->description(fn (Transaction $record): string => $record->wallet?->user?->email ?? 'N/A')
                    ->searchable(['name', 'email']) // Cho phép tìm kiếm cả theo tên và email
                    ->toggleable(),

                TextColumn::make('reference_code')
                    ->label('Mã giao dịch')
                    ->copyable()
                    ->copyMessage('Đã sao chép')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('type')
                    ->label('Loại')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Transaction::getTypeLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        Transaction::TYPE_DEPOSIT => 'success',
                        Transaction::TYPE_PAYOUT  => 'warning',
                        Transaction::TYPE_REFUND  => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('amount')
                    ->label('Số tiền')
                    ->money('VND')
                    ->sortable()
                    ->alignRight(),

                TextColumn::make('fee')
                    ->label('Phí')
                    ->money('VND')
                    ->color('gray')
                    ->alignRight(),

                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Transaction::getStatusLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        Transaction::STATUS_SUCCESS => 'success', // Màu xanh
                        Transaction::STATUS_PENDING => 'warning', // Màu vàng
                        Transaction::STATUS_FAILED  => 'danger',  // Màu đỏ
                        default => 'gray',
                    }),

                TextColumn::make('booking.booking_code')
                    ->label('Booking ID')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Thời gian')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        Transaction::TYPE_DEPOSIT => 'Nạp tiền',
                        Transaction::TYPE_PAYOUT => 'Chi trả',
                        Transaction::TYPE_REFUND => 'Hoàn tiền',
                        Transaction::TYPE_PLATFORM_FEE => 'Phí nền tảng',
                    ]),
                // Filter theo khoảng thời gian
                \Filament\Tables\Filters\Filter::make('created_at')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from'),
                        \Filament\Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn($q) => $q->whereDate('created_at', '>=', $data['from']))
                            ->when($data['until'], fn($q) => $q->whereDate('created_at', '<=', $data['until']));
                    })
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                // Các hành động mặc định
                Action::make('approve')
                    ->label('Duyệt')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Transaction $record) {
                        $record->update(['status' => 'success']); // Giả sử status của bạn là 'success'
                        Notification::make()->title('Đã duyệt giao dịch')->success()->send();
                    })
                    ->visible(fn (Transaction $record) => $record->status === Transaction::STATUS_PENDING), // Chỉ hiện khi đang chờ

                // Action: Hủy giao dịch
                Action::make('reject')
                    ->label('Hủy')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Transaction $record) {
                        $record->update(['status' => 'failed']); // Giả sử status của bạn là 'failed'
                        Notification::make()->title('Đã hủy giao dịch')->danger()->send();
                    })
                    ->visible(fn (Transaction $record) => $record->status === 'pending'),
            ]);
    }
}
