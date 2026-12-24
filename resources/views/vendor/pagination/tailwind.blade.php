@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman"
         class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <p class="text-sm text-[var(--text-muted)]">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }}
        </p>

        <div class="flex items-center gap-1">
            {{-- di layar sempit deretan nomor tidak muat, jadi diganti
                 penunjuk posisi dan hanya tombol maju-mundur yang tersisa --}}
            <span class="px-1 text-sm text-[var(--text-muted)] sm:hidden">
                Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->onFirstPage())
                <span class="inline-flex h-9 items-center rounded-lg px-3 text-sm text-[var(--text-muted)] opacity-50">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="inline-flex h-9 items-center rounded-lg border border-[var(--border)] px-3 text-sm
                          font-medium text-[var(--text-strong)] transition-colors duration-200
                          hover:bg-[var(--cream-50)] focus-visible:ring-2 focus-visible:ring-gold-500">
                    Sebelumnya
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="hidden px-2 text-sm text-[var(--text-muted)] sm:inline">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                  class="hidden size-9 items-center justify-center rounded-lg bg-gold-500
                                         text-sm font-semibold text-ink-900 sm:inline-flex">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}"
                               class="hidden size-9 items-center justify-center rounded-lg border sm:inline-flex
                                      border-[var(--border)] text-sm font-medium text-[var(--text-strong)]
                                      transition-colors duration-200 hover:bg-[var(--cream-50)]
                                      focus-visible:ring-2 focus-visible:ring-gold-500">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="inline-flex h-9 items-center rounded-lg border border-[var(--border)] px-3 text-sm
                          font-medium text-[var(--text-strong)] transition-colors duration-200
                          hover:bg-[var(--cream-50)] focus-visible:ring-2 focus-visible:ring-gold-500">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex h-9 items-center rounded-lg px-3 text-sm text-[var(--text-muted)] opacity-50">
                    Berikutnya
                </span>
            @endif
        </div>
    </nav>
@endif
