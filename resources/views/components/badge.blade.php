@props(['tone' => 'active'])

@php
    $tones = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-600/20',
        'inactive' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
        'pending' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    ];
    $dots = [
        'active' => 'bg-emerald-500',
        'brand' => 'bg-brand-500',
        'inactive' => 'bg-slate-400',
        'pending' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
    ];
    $tone = array_key_exists($tone, $tones) ? $tone : 'active';
@endphp

<span
    {{ $attributes->class('inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ' . $tones[$tone]) }}>
    <span class="size-1.5 rounded-full {{ $dots[$tone] }}"></span>{{ $slot }}
</span>
