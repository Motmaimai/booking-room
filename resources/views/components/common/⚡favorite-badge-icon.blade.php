<?php

use Livewire\Component;
use App\Models\FavoritePlace;
use App\Models\FavoriteItinerary;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    protected $listeners = ['favoriteUpdated' => '$refresh'];

    public function with()
    {
        $savedCount = 0;

        if (Auth::check()) {
            $userId = Auth::id();
            $placesCount = FavoritePlace::where('user_id', $userId)->count();
            $itinerariesCount = FavoriteItinerary::where('user_id', $userId)->count();

            $savedCount = $placesCount + $itinerariesCount;
        }

        return [
            'savedCount' => $savedCount
        ];
    }
};
?>

<a href="{{ route('user.favorites') }}"
    class="relative flex items-center justify-center w-10 h-10 rounded-full border border-gray-200 hover:border-amber-300 hover:bg-amber-50/60 transition-all duration-300 shadow-sm group"
    title="Địa điểm đã lưu">
    <i class="fa-solid fa-bookmark text-amber-500 text-sm group-hover:scale-110 transition-transform"></i>

    @if($savedCount > 0)
        <span class="absolute -top-1 -right-1 bg-amber-500 text-white text-[10px] font-black h-5 min-w-[20px] px-1 rounded-full flex items-center justify-center shadow-md border-2 border-white animate-in zoom-in duration-200">
            {{ $savedCount > 9 ? '9+' : $savedCount }}
        </span>
    @endif
</a>
