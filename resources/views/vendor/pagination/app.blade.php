@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Sayfalama" class="flex items-center justify-between gap-4 border-t border-slate-100 px-5 py-3">
        <p class="hidden text-sm text-slate-500 sm:block">
            <span class="font-medium text-slate-700">{{ $paginator->total() }}</span> kayıttan
            <span class="font-medium text-slate-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span> arası
        </p>
        <div class="flex flex-1 items-center justify-between gap-1 sm:flex-none sm:justify-end">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm opacity-50"><x-icon name="chevron-left" class="size-4" /> Önceki</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-sm"><x-icon name="chevron-left" class="size-4" /> Önceki</a>
            @endif

            <div class="hidden items-center gap-1 md:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 text-sm text-slate-400">…</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex size-8 items-center justify-center rounded-lg bg-slate-900 text-xs font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex size-8 items-center justify-center rounded-lg text-xs font-medium text-slate-600 hover:bg-slate-100">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-sm">Sonraki <x-icon name="chevron-right" class="size-4" /></a>
            @else
                <span class="btn btn-secondary btn-sm opacity-50">Sonraki <x-icon name="chevron-right" class="size-4" /></span>
            @endif
        </div>
    </nav>
@endif
