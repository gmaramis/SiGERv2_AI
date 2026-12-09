@props(['title', 'description' => null, 'breadcrumbs' => []])

<div {{ $attributes->class('page-head') }}>
    <div class="min-w-0">
        @if ($breadcrumbs)
            <nav class="mb-2 flex flex-wrap items-center gap-1.5 text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                @foreach ($breadcrumbs as $breadcrumb)
                    @if (!$loop->first)
                        <x-icon name="chevron-right" class="size-3 text-slate-400" />
                    @endif
                    @if (!empty($breadcrumb['url']))
                        <a href="{{ $breadcrumb['url'] }}" class="transition hover:text-brand-700">{{ $breadcrumb['label'] }}</a>
                    @else
                        <span class="text-slate-700">{{ $breadcrumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($description)
            <p class="page-subtitle">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
