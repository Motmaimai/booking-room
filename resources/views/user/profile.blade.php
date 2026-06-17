<x-app-layout>
    @push('meta_seo')
        {{-- Tối ưu Title: Tên User + Danh hiệu để kích thích click --}}
        <title>{{ $user->name }} - Hồ Sơ Phượt Thủ Bậc Thầy | CheckinNao</title>

        {{-- Mô tả cá nhân hóa kèm theo các chỉ số xê dịch thực tế --}}
        <meta name="description" content="Xem bản đồ hành trình xê dịch và danh sách {{ $user->places()->count() }} tọa độ check-in siêu đỉnh của {{ $user->name }} trên mạng xã hội du lịch CheckinNao.">

        {{-- Từ khóa tìm kiếm liên quan đến cá nhân và địa điểm của user --}}
        <meta name="keywords" content="{{ Str::slug($user->name, ' ') }}, hồ sơ phượt thủ, bản đồ hành trình, địa điểm checkin {{ Str::slug($user->name, ' ') }}, checkinnao, kinh nghiệm du lịch">

        {{-- Open Graph cho Facebook, Zalo --}}
        <meta property="og:type" content="profile">
        <meta property="og:profile:username" content="{{ $user->username ?? Str::slug($user->name, '') }}">
        <meta property="og:title" content="Khám phá bản đồ xê dịch của {{ $user->name }} 🎒">
        <meta property="og:description" content="{{ $user->bio ?? 'Ghé thăm trang cá nhân CheckinNao để xem những tọa độ sống ảo cực chill và hành trình chinh phục các tỉnh thành Việt Nam!' }}">

        {{-- Ảnh đại diện khi chia sẻ: Ưu tiên lấy Ảnh Bìa (Banner) của User, nếu không có thì lấy Avatar, bí quá mới lấy ảnh mặc định --}}
        <meta property="og:image" content="{{ $user->cover_photo ? $user->cover_photo_url : ($user->avatar ? $user->avatar_url : asset('images/default-profile-share.jpg')) }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        {{-- Twitter Card --}}
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Hồ Sơ Hành Trình Của {{ $user->name }} | CheckinNao">
        <meta name="twitter:description" content="Khám phá ngay bộ sưu tập điểm đến và tiến trình chinh phục bản đồ Việt Nam của {{ $user->name }}.">
        <meta name="twitter:image" content="{{ $user->cover_photo ? Storage::url($user->cover_photo) : ($user->avatar ? Storage::url($user->avatar) : asset('images/default-profile-share.jpg')) }}">
    @endpush
    <div class="min-h-screen bg-slate-50/50 pb-16">

        <livewire:user.profile-header :user="$user" />

        <div class="max-w-7xl mx-auto px-6 mt-8">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">

                <div class="md:col-span-3 space-y-6 md:sticky md:top-6">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-xs font-black uppercase tracking-widest text-gray-400 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            {{ __('28a08966-410b-4f34-9ae4-1b615d919ec2') }}
                        </h2>
                    </div>

                    <div class="bg-slate-900/50 backdrop-blur-xl border border-white/10 rounded-3xl flex flex-col relative overflow-hidden group/map min-h-[550px]">
                        <livewire:travel-map :user="$user"/>
                    </div>
                </div>

                <div class="md:col-span-9 space-y-6">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-xs font-black uppercase tracking-widest text-gray-400 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            {{ __('e0c298c2-511f-4616-bd11-0f0353a95c42') }} ({{ $user->places()->count() }})
                        </h2>
                    </div>

                    <livewire:user.profile-place-list :user="$user" />
                </div>

            </div>
        </div>

    </div>
</x-app-layout>
