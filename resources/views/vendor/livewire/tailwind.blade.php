@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';

    $baseBtn = 'inline-flex h-9 min-w-9 items-center justify-center gap-1 rounded-md px-2.5 text-sm font-medium transition duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500';
    $idle = $baseBtn.' text-slate-600 hover:bg-slate-100 hover:text-slate-900 disabled:opacity-50';
    $disabled = $baseBtn.' cursor-not-allowed text-slate-300';
    $active = $baseBtn.' bg-brand-600 font-semibold text-white shadow-sm';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
            <p class="text-sm text-slate-500">
                Menampilkan
                <span class="font-semibold text-slate-800">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</span>
                dari <span class="font-semibold text-slate-800">{{ number_format($paginator->total(), 0, ',', '.') }}</span> data
            </p>

            <div class="flex items-center gap-3">
                <span class="hidden text-sm text-slate-500 lg:inline">Halaman <span class="font-semibold text-slate-800">{{ $paginator->currentPage() }}</span> dari {{ $paginator->lastPage() }}</span>

                <div class="inline-flex items-center gap-0.5 rounded-lg border border-slate-200 bg-white p-1 shadow-sm">
                    @if ($paginator->onFirstPage())
                        <span class="{{ $disabled }}" aria-disabled="true" aria-label="Halaman sebelumnya"><x-icon name="chevron-left" class="size-4" /><span class="hidden sm:inline">Sebelumnya</span></span>
                    @else
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" class="{{ $idle }}" aria-label="Halaman sebelumnya"><x-icon name="chevron-left" class="size-4" /><span class="hidden sm:inline">Sebelumnya</span></button>
                    @endif

                    <span class="px-2 text-sm font-medium text-slate-700 sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

                    <span class="hidden items-center gap-0.5 sm:inline-flex">
                        @foreach ($elements as $element)
                            @if (is_string($element))
                                <span class="{{ $baseBtn }} text-slate-400" aria-disabled="true">…</span>
                            @endif

                            @if (is_array($element))
                                @foreach ($element as $page => $url)
                                    <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                        @if ($page == $paginator->currentPage())
                                            <span class="{{ $active }}" aria-current="page">{{ $page }}</span>
                                        @else
                                            <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="{{ $idle }}" aria-label="Ke halaman {{ $page }}">{{ $page }}</button>
                                        @endif
                                    </span>
                                @endforeach
                            @endif
                        @endforeach
                    </span>

                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" class="{{ $idle }}" aria-label="Halaman berikutnya"><span class="hidden sm:inline">Berikutnya</span><x-icon name="chevron-right" class="size-4" /></button>
                    @else
                        <span class="{{ $disabled }}" aria-disabled="true" aria-label="Halaman berikutnya"><span class="hidden sm:inline">Berikutnya</span><x-icon name="chevron-right" class="size-4" /></span>
                    @endif
                </div>
            </div>
        </nav>
    @endif
</div>
