{{--
    Ảnh người dùng đã tải lên, trình duyệt tự chọn bản vừa với khung hiển thị.
    - path: đường dẫn trên disk public, ví dụ places/v2-....webp
    - sizes: bề rộng khung ảnh theo cú pháp CSS sizes
    - priority: dùng cho ảnh lớn nằm ngay đầu trang, các ảnh khác tải khi cuộn tới
--}}
@props(['path', 'sizes' => '100vw', 'priority' => false])
@php
    use App\Services\Media\ImageUploadService;

    // Trình duyệt chặn srcset http trên trang https, nên bỏ phần tên miền khi ảnh nằm cùng website.
    $sameSite = '~https?://'.preg_quote(request()->getHttpHost(), '~').'(?=/)~i';
    $src = preg_replace($sameSite, '', ImageUploadService::publicUrl(ImageUploadService::variantPath($path, 768)));
    $candidates = preg_replace($sameSite, '', ImageUploadService::srcset($path));
    $dimensions = ImageUploadService::dimensions($path);
@endphp
<img src="{{ $src }}"
     @if($candidates) srcset="{{ $candidates }}" sizes="{{ $priority ? '' : 'auto, ' }}{{ $sizes }}" @endif
     @if($dimensions) width="{{ $dimensions[0] }}" height="{{ $dimensions[1] }}" @endif
     @if($priority) fetchpriority="high" @else loading="lazy" @endif
     decoding="async" {{ $attributes->merge(['alt' => '']) }}>
