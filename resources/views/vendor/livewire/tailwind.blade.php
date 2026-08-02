@php
    if (!isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Pagination Navigation"
            class="flex flex-col md:flex-row items-center justify-between gap-4 w-full">

            <!-- Showing Info -->
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 select-none">
                <span>{!! __('Showing') !!}</span>
                <span class="text-slate-800 dark:text-slate-200 font-bold px-0.5">{{ $paginator->firstItem() }}</span>
                <span>{!! __('to') !!}</span>
                <span class="text-slate-800 dark:text-slate-200 font-bold px-0.5">{{ $paginator->lastItem() }}</span>
                <span>{!! __('of') !!}</span>
                <span class="text-slate-800 dark:text-slate-200 font-bold px-0.5">{{ $paginator->total() }}</span>
                <span>{!! __('results') !!}</span>
            </div>

            <!-- Custom Compact Pagination Control with Page Input -->
            <div class="flex items-center gap-1.5">

                {{-- Previous Page Button --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}"
                        class="relative inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-400 dark:text-slate-600 bg-slate-50/50 dark:bg-[#11131e]/20 border border-slate-100 dark:border-[#202230]/50 cursor-not-allowed select-none opacity-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </span>
                @else
                    <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after"
                        class="relative inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-600 dark:text-slate-400 bg-slate-100/50 hover:bg-slate-200/80 dark:bg-[#11131e]/50 dark:hover:bg-[#202230] hover:text-slate-900 dark:hover:text-white border border-slate-200/60 dark:border-[#202230] transition-all duration-300 cursor-pointer active:scale-90 hover:scale-105"
                        aria-label="{{ __('pagination.previous') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                @endif

                {{-- First Page Button --}}
                @if ($paginator->currentPage() > 1)
                    <button type="button" wire:click="gotoPage(1, '{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        class="hidden sm:inline-flex items-center justify-center w-8 h-8 text-xs font-bold rounded-xl text-slate-600 dark:text-slate-400 bg-slate-100/50 hover:bg-slate-200/80 dark:bg-[#11131e]/50 dark:hover:bg-[#202230] hover:text-slate-900 dark:hover:text-white border border-slate-200/60 dark:border-[#202230] transition-all duration-300 cursor-pointer active:scale-90 hover:scale-105">
                        1
                    </button>
                    @if ($paginator->currentPage() > 3)
                        <span class="hidden sm:inline text-xs font-bold text-slate-400 dark:text-slate-600 px-0.5">...</span>
                    @endif
                @endif

                {{-- Center Page Input Box --}}
                <div class="flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-100/50 dark:bg-[#11131e]/50 border border-slate-200/60 dark:border-[#202230] text-xs font-semibold text-slate-500 dark:text-slate-400 select-none"
                    x-data="{ page: {{ $paginator->currentPage() }} }" x-effect="page = {{ $paginator->currentPage() }}">
                    <input type="number"
                        wire:key="paginator-{{ $paginator->getPageName() }}-page-input-{{ $paginator->currentPage() }}"
                        min="1" max="{{ $paginator->lastPage() }}" x-model="page"
                        class="w-12 h-6 text-center rounded-lg bg-white dark:bg-[#1e2235] border border-slate-200 dark:border-[#2b2e46] text-pink-500 font-extrabold focus:border-pink-500 outline-none transition-all [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                        x-on:keydown.enter="let p = parseInt(page); if (!isNaN(p) && p >= 1 && p <= {{ $paginator->lastPage() }}) { $wire.gotoPage(p, '{{ $paginator->getPageName() }}'); $event.target.blur(); {{ $scrollIntoViewJsSnippet }} } else { page = {{ $paginator->currentPage() }}; }"
                        x-on:blur="let p = parseInt(page); if (!isNaN(p) && p >= 1 && p <= {{ $paginator->lastPage() }} && p != {{ $paginator->currentPage() }}) { $wire.gotoPage(p, '{{ $paginator->getPageName() }}'); {{ $scrollIntoViewJsSnippet }} } else if (isNaN(p) || p < 1 || p > {{ $paginator->lastPage() }}) { page = {{ $paginator->currentPage() }}; }">
                    <span>of</span>
                    <span class="text-slate-800 dark:text-slate-200 font-bold">{{ $paginator->lastPage() }}</span>
                </div>

                {{-- Last Page Button --}}
                @if ($paginator->currentPage() < $paginator->lastPage())
                    @if ($paginator->currentPage() < $paginator->lastPage() - 2)
                        <span class="hidden sm:inline text-xs font-bold text-slate-400 dark:text-slate-600 px-0.5">...</span>
                    @endif
                    <button type="button" wire:click="gotoPage({{ $paginator->lastPage() }}, '{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        class="hidden sm:inline-flex items-center justify-center w-8 h-8 text-xs font-bold rounded-xl text-slate-600 dark:text-slate-400 bg-slate-100/50 hover:bg-slate-200/80 dark:bg-[#11131e]/50 dark:hover:bg-[#202230] hover:text-slate-900 dark:hover:text-white border border-slate-200/60 dark:border-[#202230] transition-all duration-300 cursor-pointer active:scale-90 hover:scale-105">
                        {{ $paginator->lastPage() }}
                    </button>
                @endif

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after"
                        class="relative inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-600 dark:text-slate-400 bg-slate-100/50 hover:bg-slate-200/80 dark:bg-[#11131e]/50 dark:hover:bg-[#202230] hover:text-slate-900 dark:hover:text-white border border-slate-200/60 dark:border-[#202230] transition-all duration-300 cursor-pointer active:scale-90 hover:scale-105"
                        aria-label="{{ __('pagination.next') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                @else
                    <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                        <span
                            class="relative inline-flex items-center justify-center w-8 h-8 rounded-xl text-slate-400 dark:text-slate-600 bg-slate-50/50 dark:bg-[#11131e]/20 border border-slate-100 dark:border-[#202230]/50 cursor-not-allowed select-none opacity-50"
                            aria-hidden="true">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </span>
                @endif
            </div>
        </nav>
    @endif
</div>