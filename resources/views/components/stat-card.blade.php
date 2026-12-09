@props(['label', 'value', 'change' => null, 'icon' => 'chart', 'tone' => 'brand', 'trend' => null])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600 ring-brand-100',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'violet' => 'bg-violet-50 text-violet-600 ring-violet-100',
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
        'rose' => 'bg-rose-50 text-rose-600 ring-rose-100',
        // Alias lama agar pemanggilan lama tetap berfungsi.
        'lime' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'sky' => 'bg-violet-50 text-violet-600 ring-violet-100',
    ];
    $trendClass = match ($trend) {
        'up' => 'text-emerald-600',
        'down' => 'text-rose-600',
        default => 'text-slate-500',
    };
@endphp

<x-card padding="p-5" {{ $attributes }}>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-[13px] font-medium text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-[1.75rem] font-bold leading-none tracking-tight text-slate-900 tabular-nums">{{ $value }}</p>
        </div>
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset {{ $tones[$tone] ?? $tones['brand'] }}">
            <x-icon :name="$icon" class="size-5" />
        </span>
    </div>
    @if ($change)
        <p class="mt-4 flex items-center gap-1.5 border-t border-slate-100 pt-3 text-xs font-medium {{ $trendClass }}">
            @if ($trend === 'up')
                <x-icon name="trending-up" class="size-3.5" />
            @endif
            {{ $change }}
        </p>
    @endif
</x-card>
