<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Trạng thái</x-slot>
        <x-slot name="description">Cấu hình trong file .env — xem TELEGRAM_NOTIFICATION.md. Token không bao giờ được hiển thị.</x-slot>

        <div style="display:flex; flex-wrap:wrap; gap:.75rem;">
            <x-filament::badge :color="$enabled ? 'success' : 'gray'" icon="heroicon-m-power">
                Thông báo tự động: {{ $enabled ? 'Đang bật' : 'Đang tắt' }}
            </x-filament::badge>
            <x-filament::badge :color="$configured ? 'success' : 'danger'" icon="heroicon-m-key">
                Bot token: {{ $configured ? 'Đã cấu hình' : 'Chưa cấu hình' }}
            </x-filament::badge>
            <x-filament::badge color="info" icon="heroicon-m-queue-list">Hàng đợi: {{ $queue }}</x-filament::badge>
            @if ($bot)
                <x-filament::badge color="success" icon="heroicon-m-check-circle">Bot: {{ '@'.($bot['username'] ?? '') }}</x-filament::badge>
            @elseif ($botError)
                <x-filament::badge color="danger" icon="heroicon-m-x-circle">{{ $botError }}</x-filament::badge>
            @endif
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Nhóm nhận thông báo</x-slot>
        <x-slot name="description">Nhóm không có Chat ID riêng sẽ gửi về nhóm "Quản trị chung" (TELEGRAM_CHAT_ID).</x-slot>

        <div style="display:grid; gap:.5rem;">
            @foreach ($channels as $key => $channel)
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.5rem; padding:.5rem 0; border-bottom:1px solid rgba(127,127,127,.15);">
                    <div>
                        <strong>{{ $channel['label'] }}</strong>
                        <span style="opacity:.6; font-size:.8rem;">({{ $key }})</span>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:.5rem;">
                        <x-filament::badge :color="$channel['enabled'] ? 'success' : 'gray'">{{ $channel['enabled'] ? 'Bật' : 'Tắt' }}</x-filament::badge>
                        @forelse ($channel['chats'] as $chat)
                            <x-filament::badge :color="$channel['own'] ? 'info' : 'gray'">{{ $chat }}{{ $channel['own'] ? '' : ' (dùng chung)' }}</x-filament::badge>
                        @empty
                            <x-filament::badge color="danger">Chưa có Chat ID</x-filament::badge>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Lịch sử gửi gần đây</x-slot>
        <x-slot name="description">Ghi nhận khi worker gửi xong. Chi tiết đầy đủ trong storage/logs.</x-slot>

        @if (empty($history))
            <x-filament::empty-state icon="heroicon-o-inbox" heading="Chưa có tin nào được gửi" description="Bấm “Gửi tin thử” hoặc chờ sự kiện đầu tiên. Nhớ chạy queue worker cho hàng đợi “{{ $queue }}”." />
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:.875rem; border-collapse:collapse;">
                    <thead>
                        <tr style="text-align:left; opacity:.7;">
                            <th style="padding:.4rem .5rem;">Thời gian</th>
                            <th style="padding:.4rem .5rem;">Sự kiện</th>
                            <th style="padding:.4rem .5rem;">Chat</th>
                            <th style="padding:.4rem .5rem;">Kết quả</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($history as $row)
                            <tr style="border-top:1px solid rgba(127,127,127,.15);">
                                <td style="padding:.4rem .5rem; white-space:nowrap;">{{ \Illuminate\Support\Carbon::parse($row['at'])->format('H:i:s d/m') }}</td>
                                <td style="padding:.4rem .5rem;"><code>{{ $row['event'] }}</code></td>
                                <td style="padding:.4rem .5rem;">{{ $row['chat'] }}</td>
                                <td style="padding:.4rem .5rem;">
                                    <x-filament::badge :color="$row['status'] === 'sent' ? 'success' : 'danger'">{{ $row['status'] === 'sent' ? 'Đã gửi' : 'Lỗi' }}</x-filament::badge>
                                    @if ($row['error'])<div style="opacity:.7; font-size:.75rem;">{{ $row['error'] }}</div>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
