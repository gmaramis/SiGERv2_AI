@auth
    @php
        $authUser = auth()->user();
        $initials = collect(preg_split('/\s+/', trim((string) $authUser->name)))
            ->filter()
            ->take(2)
            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        $roleName = $authUser->getRoleNames()->first();
    @endphp
    <div class="border-t border-white/10 p-4">
        <div class="flex items-center gap-3 rounded-xl bg-white/[0.04] p-2.5 ring-1 ring-inset ring-white/[0.06]">
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-400 to-brand-700 text-xs font-bold text-white">
                {{ $initials ?: '?' }}
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-[13px] font-semibold text-white">{{ $authUser->name }}</span>
                <span
                    class="mt-0.5 block truncate text-[11px] text-slate-400">{{ $roleName ? \Illuminate\Support\Str::title(str_replace('_', ' ', $roleName)) : 'Akun aktif' }}</span>
            </span>
            <form method="POST" action="{{ url('/logout') }}">
                @csrf
                <button type="submit" aria-label="Keluar" title="Keluar"
                    class="rounded-lg p-2 text-slate-400 transition hover:bg-white/10 hover:text-white">
                    <x-icon name="logout" class="size-4" />
                </button>
            </form>
        </div>
    </div>
@endauth
