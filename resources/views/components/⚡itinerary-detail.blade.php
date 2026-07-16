<?php

use Livewire\Component;
use App\Models\ItineraryComment;

new class extends Component
{
    public $itinerary;
    public $commentBody = '';

    public function mount($itinerary)
    {
        // Lấy lịch trình kèm theo thông tin ngày và người đăng
        $this->itinerary = $itinerary;
    }

    public function sendComment()
    {
        if (!Auth::check()) return;

        $this->validate(['commentBody' => 'required|min:3']);

        ItineraryComment::create([
            'user_id' => Auth::id(),
            'itinerary_id' => $this->itinerary->id,
            'comment' => $this->comment
        ]);

        $this->comment = ''; // Reset input
        $this->dispatch('notify', message: 'Đã gửi bình luận!');
    }
};
?>

<div class="max-w-4xl mx-auto px-4 py-12">
    {{-- Header --}}
    <div class="mb-8">
        <h1 class="text-4xl font-black text-slate-900 mb-4">{{ $itinerary->title }}</h1>
        <div class="flex items-center gap-4 text-sm text-slate-500">
            <span class="bg-rose-100 text-rose-600 px-3 py-1 rounded-lg font-bold uppercase text-[10px]">
                {{ $itinerary->days->count() }} Ngày
            </span>
            <span>Đăng bởi: <strong>{{ $itinerary->user->name }}</strong></span>
            <span>{{ $itinerary->created_at->format('d/m/Y') }}</span>
        </div>
    </div>

    {{-- Ảnh bìa --}}
    @if($itinerary->thumbnail)
        <img src="{{ asset('storage/'.$itinerary->thumbnail) }}" class="w-full h-80 object-cover rounded-3xl mb-8 shadow-lg">
    @endif

    {{-- Nội dung --}}
    <div class="prose max-w-none mb-12">
        <p class="text-slate-600">{{ $itinerary->description }}</p>
    </div>

    <div class="space-y-12 mb-12">
        @foreach($itinerary->days as $day)
            <div>
                {{-- Header ngày --}}
                <div class="flex items-center gap-4 mb-8">
                    <div class="w-40 h-12 flex items-center justify-center bg-slate-900 text-white rounded-2xl font-black text-xl shadow-lg">
                        Ngày {{ $day->day_number }}
                    </div>
                    <h3 class="text-2xl font-black text-slate-800 uppercase tracking-tighter">{{ $day->title }}</h3>
                </div>

                {{-- Timeline container --}}
                <div class="space-y-6 border-l-2 border-slate-200 ml-6 pl-8">
                    @foreach($day->activities as $activity)
                        <div class="relative">
                            {{-- Điểm chấm tròn trên line --}}
                            <div class="absolute -left-[60px] top-1 px-2 py-0.5 bg-rose-500 text-white text-[10px] font-black rounded-lg shadow-md border-2 border-white uppercase whitespace-nowrap">
                                {{ $activity['time'] }} giờ
                            </div>

                            {{-- Content card --}}
                            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm hover:border-rose-200 transition-all">
                                @if(!empty($activity['thumbnail']))
                                    <div class="aspect-[16/9] w-full mb-4 overflow-hidden rounded-2xl">
                                        <img src="{{ asset('storage/'.$activity['thumbnail']) }}" class="w-full h-full object-cover">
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

    <div class="bg-gray-50 rounded-[2.5rem] p-8 mb-12">
        <h3 class="text-lg font-black text-slate-800 mb-8 uppercase tracking-tight">
            {{ __('bc116787-acd2-4c80-a483-eb50fc783f62') }}
        </h3>

        @auth
            <div class="flex gap-4 mb-10 p-6 bg-slate-50 border border-slate-100 rounded-3xl">
                <img src="{{ auth()->user()->avatar_url }}" class="w-12 h-12 rounded-2xl object-cover shrink-0 shadow-sm">
                <div class="flex-1 relative">
                    <textarea wire:model="commentBody"
                            placeholder="{{ __('d275e0c4-01b5-4fd2-8fe4-54928f8f4681') }}"
                            class="w-full border-none rounded-2xl bg-white p-4 text-sm focus:ring-2 focus:ring-rose-500/20 min-h-[100px] resize-none"></textarea>
                    <button wire:click="sendComment"
                            class="absolute bottom-3 right-3 bg-slate-900 text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-rose-500 transition-colors shadow-lg shadow-slate-200">
                        {{ __('ed35ec33-e6d6-4499-ab51-0eeae2388ee9') }}
                    </button>
                </div>
            </div>
        @else
            <div class="text-center py-8 bg-slate-50 rounded-3xl border border-dashed border-slate-200 mb-10">
                <p class="text-sm text-slate-500 font-medium">
                    {{ __('f1e14398-810e-4a1d-94c0-55136d0f302c') }}
                    <a href="/login" class="text-rose-500 font-black underline">{{ __('307a6cf6-f423-4f3d-95e4-9ef9447ab520') }}</a>
                    {{ __('8a0189c9-a85e-45bb-8c02-8111dc411b40') }}
                </p>
            </div>
        @endauth

        {{-- Danh sách bình luận --}}
        <div class="space-y-6">
            @foreach($itinerary->comments as $comment)
                <div class="flex gap-4 group">
                        <img src="{{ $comment->user->avatar_url }}" class="w-10 h-10 rounded-xl object-cover shrink-0">
                        <div class="flex-1">
                            <div class="bg-white p-4 rounded-2xl rounded-tl-none shadow-sm relative">
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-xs font-black text-gray-900 uppercase tracking-tighter">{{ $comment->user->name }}</span>
                                    <span class="text-[9px] font-bold text-gray-300 uppercase tracking-widest">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-gray-600 text-sm leading-relaxed">{{ $comment->comment }}</p>
                            </div>
                        </div>
                    </div>
            @endforeach
        </div>
    </div>

</div>
