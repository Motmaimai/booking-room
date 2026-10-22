{{-- Nút bấm "bulletproof" cho email. Tham số: url, label, color (tuỳ chọn) --}}
@php $btnColor = $color ?? '#F43F5E'; @endphp
<table role="presentation" class="ck-btn" cellpadding="0" cellspacing="0" border="0" align="{{ $align ?? 'center' }}" style="margin:0 auto;">
    <tr>
        <td align="center" bgcolor="{{ $btnColor }}" style="border-radius:14px; background-color:{{ $btnColor }};">
            <a href="{{ $url }}" target="_blank" rel="noopener"
                style="display:inline-block; padding:14px 28px; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:14px;">
                {{ $label }}
            </a>
        </td>
    </tr>
</table>
