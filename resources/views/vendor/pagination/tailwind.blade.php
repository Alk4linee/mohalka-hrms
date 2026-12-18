@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-sm text-corporate">
            Menampilkan <span class="font-semibold text-navy">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-navy">{{ $paginator->lastItem() }}</span>
            dari <span class="font-semibold text-navy">{{ $paginator->total() }}</span> data
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="flex size-9 cursor-not-allowed items-center justify-center rounded-xl text-soft"><i data-lucide="chevron-left" class="size-4"></i></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex size-9 items-center justify-center rounded-xl text-navy transition hover:bg-white/80" aria-label="Sebelumnya">
                    <i data-lucide="chevron-left" class="size-4"></i>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="flex size-9 items-center justify-center text-sm text-corporate">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="flex size-9 items-center justify-center rounded-xl bg-navy text-sm font-bold text-white shadow-lg shadow-navy/20">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="flex size-9 items-center justify-center rounded-xl text-sm font-semibold text-navy transition hover:bg-white/80">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex size-9 items-center justify-center rounded-xl text-navy transition hover:bg-white/80" aria-label="Berikutnya">
                    <i data-lucide="chevron-right" class="size-4"></i>
                </a>
            @else
                <span class="flex size-9 cursor-not-allowed items-center justify-center rounded-xl text-soft"><i data-lucide="chevron-right" class="size-4"></i></span>
            @endif
        </div>
    </nav>
@endif
