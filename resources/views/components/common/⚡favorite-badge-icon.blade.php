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
    aria-label="{{ __('3b76cbea-56ff-4374-a766-f17edf21a46f') }}{{ $savedCount > 0 ? ' (' . $savedCount . ')' : '' }}" title="{{ __('3b76cbea-56ff-4374-a766-f17edf21a46f') }}"
    class="ck-focus group relative flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-sm ring-1 ring-paper-300 transition hover:ring-amber-300">
    <i class="fa-solid fa-bookmark text-sm text-amber-500 transition-transform group-hover:scale-110" aria-hidden="true"></i>

    @if($savedCount > 0)
        <span class="absolute -right-1 -top-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full border-2 border-paper bg-amber-500 px-1 text-[10px] font-bold text-white shadow" aria-hidden="true">
            {{ $savedCount > 9 ? '9+' : $savedCount }}
        </span>
    @endif
</a>
