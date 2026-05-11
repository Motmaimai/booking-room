<div class="review-paging">
    @if ($paginator->hasPages())
        <ul class="pagination">

            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <li class="page-item disabled">
                    <span>Prev</span>
                </li>
            @else
                <li class="page-item">
                    <span wire:click="previousPage" >
                        Prev
                    </span>
                </li>
            @endif


            {{-- Page numbers --}}
            @foreach ($elements as $element)

                @if (is_string($element))
                    <li class="page-item disabled">
                        <span>{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)

                        @if ($page == $paginator->currentPage())
                            <li class="page-item active">
                                <span>{{ $page }}</span>
                            </li>
                        @else
                            <li class="page-item">
                                <span
                                    wire:click="gotoPage({{ $page }})"
                                >
                                    {{ $page }}
                                </span>
                            </li>
                        @endif

                    @endforeach
                @endif

            @endforeach


            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <span wire:click="nextPage" >
                        Next
                    </span>
                </li>
            @else
                <li class="page-item disabled">
                    <span>Next</span>
                </li>
            @endif

        </ul>
    @endif
</div>