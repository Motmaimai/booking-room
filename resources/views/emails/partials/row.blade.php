{{-- Một dòng nhãn / giá trị trong bảng thông tin. Tham số: label, value, strong, last, html (đặt true khi value đã là HTML an toàn) --}}
<tr>
    <td style="padding:10px 0; {{ empty($last) ? 'border-bottom:1px dashed #E6D5BA;' : '' }} font-size:13px; color:#6B7280; width:42%;" valign="top">{{ $label }}</td>
    <td style="padding:10px 0; {{ empty($last) ? 'border-bottom:1px dashed #E6D5BA;' : '' }} font-size:14px; color:#14213D; text-align:right; {{ !empty($strong) ? 'font-weight:700;' : 'font-weight:600;' }}" valign="top">{!! !empty($html) ? $value : e($value) !!}</td>
</tr>
