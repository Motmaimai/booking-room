@extends('emails.layouts.base')

@section('title', 'Thông báo mới trên CheckIn Nào')
@section('preheader', 'Bạn có ' . $notifications->count() . ' thông báo chưa xem trên CheckIn Nào.')
@section('eyebrow', 'Hộp thư chuyến đi')

@section('content')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:32px 36px 8px;">
                <p class="ck-hand" style="margin:0; font-size:24px; color:#E11D48;">Có thư cho bạn nè!</p>
                <h1 class="ck-display ck-h1" style="margin:6px 0 10px; font-size:28px; line-height:34px; font-weight:600; color:#14213D;">{{ $notifications->count() }} thông báo bạn chưa xem</h1>
                <p style="margin:0; font-size:15px; line-height:24px; color:#4B5563;">Dưới đây là những tương tác gần đây trên tài khoản của bạn.</p>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" style="padding:18px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #E6D5BA; border-radius:16px; background-color:#FFFDF9;">
                    @forelse($notifications as $item)
                        <tr>
                            <td width="52" valign="top" style="padding:14px 0 14px 16px; {{ $loop->last ? '' : 'border-bottom:1px dashed #E6D5BA;' }}">
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" valign="middle" style="width:36px; height:36px; background-color:#FFF1F2; border-radius:12px; font-size:16px; text-align:center;">🔔</td></tr></table>
                            </td>
                            <td valign="top" style="padding:14px 16px 14px 10px; {{ $loop->last ? '' : 'border-bottom:1px dashed #E6D5BA;' }}">
                                <p style="margin:0; font-size:14px; font-weight:700; color:#14213D;">{{ $item->title }}</p>
                                @if(!empty($item->content))<p style="margin:3px 0 0; font-size:13px; line-height:19px; color:#4B5563;">{{ \Illuminate\Support\Str::limit(strip_tags($item->content), 140) }}</p>@endif
                                <p style="margin:4px 0 0; font-size:11px; color:#9CA3AF;">{{ $item->created_at->diffForHumans() }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr><td style="padding:18px; font-size:14px; color:#6B7280; text-align:center;">Không có thông báo mới.</td></tr>
                    @endforelse
                </table>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:26px 36px 34px;">
                @include('emails.partials.button', ['url' => route('user.notifications'), 'label' => 'Xem tất cả thông báo'])
            </td>
        </tr>
    </table>
@endsection

@section('footer_note')
    Bạn nhận email tổng hợp này vì có thông báo chưa đọc trên tài khoản CheckIn Nào.
@endsection
