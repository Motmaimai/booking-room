@if ($paginator->isNotEmpty())
    <nav class="flex items-center justify-center gap-2 mt-8">
        {{-- Previous Page --}}
        @if ($paginator->onFirstPage())
            <span class="px-4 py-2 text-xs font-black uppercase tracking-widest text-gray-300 bg-gray-50 rounded-2xl cursor-not-allowed">
                Prev
            </span>
        @else
            <button wire:click="previousPage" class="px-4 py-2 text-xs font-black uppercase tracking-widest text-gray-600 bg-white border border-gray-100 rounded-2xl hover:bg-gray-50 transition-all">
                Prev
            </button>
        @endif

        {{-- Page Numbers --}}
        @foreach ($elements as $element)
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="px-4 py-2 text-xs font-black text-white bg-gray-900 rounded-2xl shadow-lg">
                            {{ $page }}
                        </span>
                    @else
                        <button wire:click="gotoPage({{ $page }})" class="px-4 py-2 text-xs font-black text-gray-600 bg-white border border-gray-100 rounded-2xl hover:bg-gray-50 transition-all">
                            {{ $page }}
                        </button>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next Page --}}
        @if ($paginator->hasMorePages())
            <button wire:click="nextPage" class="px-4 py-2 text-xs font-black uppercase tracking-widest text-gray-600 bg-white border border-gray-100 rounded-2xl hover:bg-gray-50 transition-all">
                Next
            </button>
        @else
            <span class="px-4 py-2 text-xs font-black uppercase tracking-widest text-gray-300 bg-gray-50 rounded-2xl cursor-not-allowed">
                Next
            </span>
        @endif
    </nav>
@endif
