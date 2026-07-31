<?php

use Livewire\Component;
use App\Models\ItineraryComment;
use App\Models\ItineraryLike;
use App\Models\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $itinerary;
    public $commentBody = '';

    public function mount($itinerary)
    {
        $this->itinerary = $itinerary;
    }

    public function sendComment()
    {
        if (!Auth::check()) return;

        $this->validate(['commentBody' => 'required|min:3']);

        ItineraryComment::create([
            'user_id' => Auth::id(),
            'itinerary_id' => $this->itinerary->id,
            'comment' => $this->commentBody
        ]);

        if ($this->itinerary->user_id !== Auth::id()) {
            Notification::create([
                'user_id'    => $this->itinerary->user_id,
                'title'      => __('Thông báo mới'),
                'content'    => Auth::user()->name . ' ' . __('đã bình luận về lịch trình của bạn: ') . '"' . Str::limit($this->itinerary->title, 30) . '"',
                'icon'       => 'fa-regular fa-comment',
                'type'       => Notification::TYPE_INFO,
                'action_url' => route('itinerary.detail', $this->itinerary->slug),
            ]);
        }

        $this->commentBody = '';
        $this->dispatch('notify', message: 'Đã gửi bình luận!');
    }

    public function toggleLike()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();

        $existingLike = ItineraryLike::where('user_id', $userId)
            ->where('itinerary_id', $this->itinerary->id)
            ->first();

        if ($existingLike) {
            $existingLike->delete();
        } else {
            ItineraryLike::create([
                'user_id' => $userId,
                'itinerary_id' => $this->itinerary->id,
            ]);
        }

        $this->itinerary->load('likes');
    }
};
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-8">
        <h1 class="text-3xl sm:text-4xl font-black text-slate-900 mb-4">{{ $itinerary->title }}</h1>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
            <div class="flex items-center gap-3 text-sm text-slate-500">
                <span class="bg-rose-100 text-rose-600 px-3 py-1 rounded-lg font-bold uppercase text-[10px] tracking-wider shrink-0">
                    {{ $itinerary->days->count() }} {{ __('Ngày') }}
                </span>
                <span class="truncate">Đăng bởi: <strong class="text-slate-700">{{ $itinerary->user->name }}</strong></span>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->url()) }}"
                target="_blank" rel="noopener noreferrer"
                class="flex-1 sm:flex-none flex items-center justify-center gap-1.5 px-3 py-2 sm:py-1.5 rounded-full bg-[#1877F2]/10 hover:bg-[#1877F2] text-[#1877F2] hover:text-white text-xs font-bold transition-all duration-300 shadow-sm"
                title="Chia sẻ lên Facebook">
                    <i class="fa-brands fa-facebook text-sm"></i>
                    <span class="text-[11px]">Facebook</span>
                </a>

                <a href="https://zalo.me/share?url={{ urlencode(request()->url()) }}"
                target="_blank" rel="noopener noreferrer"
                class="flex-1 sm:flex-none flex items-center justify-center gap-1.5 px-3 py-2 sm:py-1.5 rounded-full bg-[#0068FF]/10 hover:bg-[#0068FF] text-[#0068FF] hover:text-white text-xs font-bold transition-all duration-300 shadow-sm"
                title="Chia sẻ qua Zalo">
                    <span class="w-4 h-4 rounded bg-[#0068FF] flex items-center justify-center text-white font-black text-[10px] leading-none transition-colors duration-300">
                        Z
                    </span>
                    <span class="text-[11px]">Zalo</span>
                </a>

                <button wire:click="toggleLike"
                    class="flex-1 sm:flex-none flex items-center justify-center gap-1.5 px-4 py-2 sm:py-1.5 rounded-full transition-all duration-300 shadow-sm active:scale-95 font-bold text-xs
                    {{ $itinerary->isLikedBy(auth()->user()) ? 'bg-rose-500 text-white shadow-rose-500/30' : 'bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white' }}"
                    title="Thích lịch trình này">
                    <i class="fa-solid fa-heart text-xs {{ $itinerary->isLikedBy(auth()->user()) ? 'animate-heartbeat text-white' : '' }}"></i>
                    <span class="text-[11px]">{{ $itinerary->likes->count() }}</span>
                </button>
            </div>
        </div>
    </div>

    @if($itinerary->thumbnail)
        <img src="{{ asset('storage/'.$itinerary->thumbnail) }}" class="w-full h-80 object-cover rounded-3xl mb-8 shadow-lg">
    @endif

    <div class="prose max-w-none mb-12">
        <p class="text-slate-600">{{ $itinerary->description }}</p>
    </div>

    <div class="space-y-12 mb-12">
        @foreach($itinerary->days as $day)
            <div>
                <div class="flex items-center gap-4 mb-8">
                    <div class="w-40 h-12 flex items-center justify-center bg-slate-900 text-white rounded-2xl font-black text-xl shadow-lg">
                        Ngày {{ $day->day_number }}
                    </div>
                    <h3 class="text-2xl font-black text-slate-800 uppercase tracking-tighter">{{ $day->title }}</h3>
                </div>

                <div class="space-y-6 border-l-2 border-slate-200 ml-6 pl-8">
                    @foreach($day->activities as $activity)
                        <div class="relative">
                            <div class="absolute -left-[60px] top-1 px-2 py-0.5 bg-rose-500 text-white text-[10px] font-black rounded-lg shadow-md border-2 border-white uppercase whitespace-nowrap">
                                {{ $activity['time'] }} giờ
                            </div>

                            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm hover:border-rose-200 transition-all">
                                @php
                                    $thumbnails = $activity['thumbnail'] ?? [];
                                @endphp

                                @if(!empty($thumbnails) && is_array($thumbnails))
                                    <div class="grid grid-cols-2 gap-2 mb-4">
                                        @foreach($thumbnails as $thumb)
                                            <div class="aspect-video w-full overflow-hidden rounded-2xl">
                                                <img src="{{ asset('storage/'.$thumb) }}" class="w-full h-full object-cover">
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="flex items-center gap-3 mb-3">
                                    @php
                                        $typeInfo = config('activities.types.' . $activity['activity_type']);
                                    @endphp

                                    <div class="flex items-center gap-2 px-3 py-1 bg-rose-50 rounded-lg text-rose-600">
                                        <i class="fa-solid {{ $typeInfo['icon'] ?? 'fa-circle' }} text-xs"></i>
                                        <span class="text-[11px] font-black uppercase tracking-widest">
                                            {{ __($typeInfo['label'] ?? 'Khác') }}
                                        </span>
                                    </div>
                                </div>

                                @if(!empty($activity['content']))
                                    <p class="text-sm text-slate-600 leading-relaxed">
                                        {{ $activity['content'] }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-gray-50 rounded-[2rem] sm:rounded-[2.5rem] p-4 sm:p-8 mb-12">
        <h3 class="text-lg font-black text-slate-800 mb-6 sm:mb-8 uppercase tracking-tight px-2 sm:px-0">
            {{ __('bc116787-acd2-4c80-a483-eb50fc783f62') }}
        </h3>

        @auth
            <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 mb-8 sm:mb-10 p-4 sm:p-6 bg-slate-50 border border-slate-100 rounded-3xl">
                <div class="flex items-center gap-3 sm:block">
                    <img src="{{ auth()->user()->avatar_url }}" class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl object-cover shrink-0 shadow-sm">
                    <span class="sm:hidden text-xs font-bold text-gray-800">{{ auth()->user()->name }}</span>
                </div>
                <div class="flex-1 relative">
                    <textarea wire:model="commentBody"
                            placeholder="{{ __('d275e0c4-01b5-4fd2-8fe4-54928f8f4681') }}"
                            class="w-full border-none rounded-2xl bg-white p-4 text-sm focus:ring-2 focus:ring-rose-500/20 min-h-[100px] resize-none shadow-sm"></textarea>
                    <button wire:click="sendComment"
                            class="absolute bottom-3 right-3 bg-slate-900 text-white px-5 sm:px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-rose-500 transition-colors shadow-lg shadow-slate-200">
                        {{ __('ed35ec33-e6d6-4499-ab51-0eeae2388ee9') }}
                    </button>
                </div>
            </div>
        @else
            <div class="text-center py-6 sm:py-8 bg-slate-50 rounded-3xl border border-dashed border-slate-200 mb-10 mx-2 sm:mx-0">
                <p class="text-sm text-slate-500 font-medium px-4">
                    {{ __('f1e14398-810e-4a1d-94c0-55136d0f302c') }}
                    <a href="/login" class="text-rose-500 font-black underline">{{ __('307a6cf6-f423-4f3d-95e4-9ef9447ab520') }}</a>
                    {{ __('8a0189c9-a85e-45bb-8c02-8111dc411b40') }}
                </p>
            </div>
        @endauth

        <div class="space-y-4 sm:space-y-6">
            @foreach($itinerary->comments->sortByDesc('created_at') as $comment)
                <div class="flex items-start gap-3 sm:gap-4 group">
                    <img src="{{ $comment->user->avatar_url }}" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl object-cover shrink-0 shadow-sm mt-1">
                    <div class="flex-1 min-w-0">
                        <div class="bg-white p-3.5 sm:p-4 rounded-2xl rounded-tl-none shadow-sm relative">
                            <div class="flex justify-between items-center gap-2 mb-1">
                                <span class="text-xs font-black text-gray-900 uppercase tracking-tighter truncate">{{ $comment->user->name }}</span>
                                <span class="text-[9px] font-bold text-gray-300 uppercase tracking-widest shrink-0">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-gray-600 text-sm leading-relaxed break-words">{{ $comment->comment }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>
