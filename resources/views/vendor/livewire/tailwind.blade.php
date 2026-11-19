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
            <div class="text-xs text-muted-foreground select-none">
                <span>{!! __('Showing') !!}</span>
                <span class="text-foreground font-medium font-mono tabular-nums px-0.5">{{ $paginator->firstItem() }}</span>
                <span>{!! __('to') !!}</span>
                <span class="text-foreground font-medium font-mono tabular-nums px-0.5">{{ $paginator->lastItem() }}</span>
                <span>{!! __('of') !!}</span>
                <span class="text-foreground font-medium font-mono tabular-nums px-0.5">{{ $paginator->total() }}</span>
                <span>{!! __('results') !!}</span>
            </div>

            <!-- Shadcn Compact Pagination -->
            <div class="flex items-center gap-1.5">

                {{-- Previous Page Button --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-md text-muted-foreground bg-muted/40 border border-border cursor-not-allowed select-none opacity-40">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </span>
                @else
                    <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-md text-foreground bg-background hover:bg-accent border border-border transition-colors cursor-pointer"
                        aria-label="{{ __('pagination.previous') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                @endif

                {{-- First Page Button --}}
                @if ($paginator->currentPage() > 1)
                    <button type="button" wire:click="gotoPage(1, '{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        class="hidden sm:inline-flex items-center justify-center min-w-8 h-8 px-2 text-xs font-medium font-mono tabular-nums rounded-md text-muted-foreground hover:text-foreground bg-background hover:bg-accent border border-border transition-colors cursor-pointer">
                        1
                    </button>
                    @if ($paginator->currentPage() > 3)
                        <span class="hidden sm:inline text-xs text-muted-foreground px-1">...</span>
                    @endif
                @endif

                {{-- Center Page Input Box --}}
                <div class="flex items-center gap-1.5 px-2.5 h-8 rounded-md bg-muted/40 border border-border text-xs text-muted-foreground select-none"
                    x-data="{ page: {{ $paginator->currentPage() }} }" x-effect="page = {{ $paginator->currentPage() }}">
                    <input type="number"
                        wire:key="paginator-{{ $paginator->getPageName() }}-page-input-{{ $paginator->currentPage() }}"
                        min="1" max="{{ $paginator->lastPage() }}" x-model="page"
                        class="w-10 h-6 text-center rounded-sm bg-background border border-input text-foreground font-mono font-medium tabular-nums focus:border-ring outline-none transition-colors [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                        x-on:keydown.enter="let p = parseInt(page); if (!isNaN(p) && p >= 1 && p <= {{ $paginator->lastPage() }}) { $wire.gotoPage(p, '{{ $paginator->getPageName() }}'); $event.target.blur(); {{ $scrollIntoViewJsSnippet }} } else { page = {{ $paginator->currentPage() }}; }"
                        x-on:blur="let p = parseInt(page); if (!isNaN(p) && p >= 1 && p <= {{ $paginator->lastPage() }} && p != {{ $paginator->currentPage() }}) { $wire.gotoPage(p, '{{ $paginator->getPageName() }}'); {{ $scrollIntoViewJsSnippet }} } else if (isNaN(p) || p < 1 || p > {{ $paginator->lastPage() }}) { page = {{ $paginator->currentPage() }}; }">
                    <span>of</span>
                    <span class="text-foreground font-medium font-mono tabular-nums">{{ $paginator->lastPage() }}</span>
                </div>

                {{-- Last Page Button --}}
                @if ($paginator->currentPage() < $paginator->lastPage())
                    @if ($paginator->currentPage() < $paginator->lastPage() - 2)
                        <span class="hidden sm:inline text-xs text-muted-foreground px-1">...</span>
                    @endif
                    <button type="button" wire:click="gotoPage({{ $paginator->lastPage() }}, '{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        class="hidden sm:inline-flex items-center justify-center min-w-8 h-8 px-2 text-xs font-medium font-mono tabular-nums rounded-md text-muted-foreground hover:text-foreground bg-background hover:bg-accent border border-border transition-colors cursor-pointer">
                        {{ $paginator->lastPage() }}
                    </button>
                @endif

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-md text-foreground bg-background hover:bg-accent border border-border transition-colors cursor-pointer"
                        aria-label="{{ __('pagination.next') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                @else
                    <span aria-disabled="true" aria-label="{{ __('pagination.next') }}"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-md text-muted-foreground bg-muted/40 border border-border cursor-not-allowed select-none opacity-40">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </span>
                @endif
            </div>
        </nav>
    @endif
</div>
