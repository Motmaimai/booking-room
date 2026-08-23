<?php

use Livewire\Component;

new class extends Component
{
    public $show = false;
    public $url = '';
    public $title = '';

    protected $listeners = ['openShareModal' => 'openModal'];

    public function openModal($url, $title = '')
    {
        $this->url = $url;
        $this->title = $title;
        $this->show = true;
    }

    public function closeModal()
    {
        $this->show = false;
    }
};
?>

<div>
    @if($show)
        <div class="fixed inset-0 z-50 flex items-center justify-center backdrop-blur-sm p-4"
             wire:transition.opacity
             wire:click.self="closeModal">
            <div class="bg-white rounded-[2rem] max-w-md w-full p-6 shadow-2xl relative border border-gray-100">

                <button wire:click="closeModal" type="button" class="absolute top-5 right-5 w-9 h-9 rounded-full bg-gray-50 hover:bg-gray-100 text-gray-400 hover:text-gray-700 flex items-center justify-center transition-all cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>

                <div wire:loading.flex class="absolute inset-0 z-10 bg-white/80 backdrop-blur-xs rounded-[2rem] items-center justify-center flex-col gap-3">
                    <i class="fa-solid fa-spinner animate-spin text-2xl text-rose-500"></i>
                    <span class="text-xs font-bold text-slate-500 animate-pulse">Đang tạo liên kết chia sẻ...</span>
                </div>

                <h3 class="text-lg font-black text-gray-900 mb-1">Chia sẻ tọa độ 🚀</h3>
                <p class="text-xs text-gray-400 font-medium mb-6">Lan tỏa địa điểm thú vị này đến bạn bè ngay nhé!</p>

                <div class="grid grid-cols-4 gap-3 mb-6">
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}" target="_blank" rel="noopener noreferrer"
                       class="flex flex-col items-center justify-center p-3 rounded-2xl bg-blue-50 hover:bg-blue-100 border border-blue-100 text-blue-600 transition-all gap-1.5 group">
                        <i class="fa-brands fa-facebook-f text-lg group-hover:scale-110 transition-transform"></i>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Facebook</span>
                    </a>

                    <a href="https://chat.zalo.me/?share=true&url={{ urlencode($url) }}" target="_blank" rel="noopener noreferrer"
                       class="flex flex-col items-center justify-center p-3 rounded-2xl bg-sky-50 hover:bg-sky-100 border border-sky-100 text-sky-600 transition-all gap-1.5 group">
                        <span class="font-black text-xs group-hover:scale-110 transition-transform">Zalo</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Zalo</span>
                    </a>

                    <a href="https://twitter.com/intent/tweet?url={{ urlencode($url) }}&text={{ urlencode($title) }}" target="_blank" rel="noopener noreferrer"
                        class="flex flex-col items-center justify-center p-3 rounded-2xl bg-gray-50 hover:bg-gray-100 border border-gray-200 text-gray-800 transition-all gap-1.5 group">
                        <div class="w-5 h-5 flex items-center justify-center text-gray-800 group-hover:scale-110 transition-transform">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                            </svg>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Twitter</span>
                    </a>

                    <a href="https://t.me/share/url?url={{ urlencode($url) }}&text={{ urlencode($title) }}" target="_blank" rel="noopener noreferrer"
                       class="flex flex-col items-center justify-center p-3 rounded-2xl bg-cyan-50 hover:bg-cyan-100 border border-cyan-100 text-cyan-500 transition-all gap-1.5 group">
                        <i class="fa-brands fa-telegram text-lg group-hover:scale-110 transition-transform"></i>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Telegram</span>
                    </a>
                </div>

                <div class="flex items-center gap-2 p-1.5 bg-white border-2 border-gray-100 hover:border-gray-200 rounded-2xl transition-all shadow-sm"
                    x-data="{ copied: false }">
                    <input type="text" readonly value="{{ $url }}"
                        class="outline-none border-none focus:outline-none focus:ring-0 w-full bg-transparent px-3 text-xs font-semibold text-gray-600 select-all">

                    <button type="button"
                            @click="
                                navigator.clipboard.writeText('{{ $url }}');
                                copied = true;
                                $wire.dispatch('notify', { type: 'success', message: 'Đã sao chép liên kết vào bộ nhớ tạm!' });
                                setTimeout(() => copied = false, 2500);
                            "
                            class="px-4 py-2.5 bg-rose-500 hover:bg-rose-600 text-white rounded-xl text-xs font-black uppercase tracking-wider transition-all shrink-0 shadow-md shadow-rose-500/20 active:scale-95 cursor-pointer relative">
                        <span x-show="!copied">Sao chép</span>
                        <span x-show="copied" x-cloak class="flex items-center gap-1">
                            <i class="fa-solid fa-check"></i> Đã chép
                        </span>
                    </button>
                </div>

            </div>
        </div>
    @endif
</div>
