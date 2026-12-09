@php
    $suggestions = collect([
        ['Berapa kehadiran minggu ini?', $insights['access']['attendance_data'] ?? false],
        ['Berapa jumlah jemaat per status?', $insights['access']['member_data'] ?? false],
        ['Siapa jemaat yang perlu dikunjungi?', $insights['access']['visit_recommendations'] ?? false],
        ['Siapa yang berulang tahun minggu ini?', $insights['access']['member_data'] ?? false],
        ['Berapa pendatang baru bulan ini?', $insights['access']['newcomer_data'] ?? false],
        ['Kegiatan apa saja bulan ini?', $insights['access']['event_data'] ?? false],
        ['Kelas mana yang paling aktif?', $insights['access']['class_data'] ?? false],
        ['Apa syarat menjadi jemaat tetap?', true],
    ])
        ->filter(fn($item) => $item[1])
        ->pluck(0)
        ->take(6);
@endphp

<section class="page" aria-labelledby="assistant-heading">
    <x-page-header title="Asisten Gereja"
        description="Tanyakan ringkasan data pelayanan. Jawaban disusun langsung dari data SIGER KAIROS sesuai hak akses akun Anda.">
        <x-slot:actions>
            @if (count($messages) > 0)
                <button type="button" wire:click="clearConversation" class="btn-secondary">
                    <x-icon name="refresh" class="size-4" />
                    Percakapan baru
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Ringkasan cepat --}}
    @if (isset($insights['members']) ||
            isset($insights['attendance']) ||
            isset($insights['newcomers']) ||
            isset($insights['visit_recommendations']))
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @isset($insights['members'])
                <x-stat-card label="Total anggota" :value="number_format($insights['members']['total'], 0, ',', '.')" :change="collect($insights['members']['by_status'])
                    ->map(fn($total, $status) => ($status ?: 'Tanpa status') . ' ' . number_format($total, 0, ',', '.'))
                    ->implode(' · ')" icon="users" tone="brand" />
            @endisset
            @isset($insights['attendance'])
                <x-stat-card label="Catatan hadir 30 hari" :value="number_format($insights['attendance']['present_30_days'], 0, ',', '.')" :change="number_format($insights['attendance']['unique_attendees_30_days'], 0, ',', '.') . ' orang berbeda hadir'" icon="clipboard-check" tone="emerald" />
            @endisset
            @isset($insights['newcomers'])
                <x-stat-card label="Pendatang baru bulan ini" :value="number_format($insights['newcomers']['this_month'], 0, ',', '.')" :change="number_format($insights['newcomers']['last_month'], 0, ',', '.') . ' orang pada bulan lalu'" icon="user-plus" tone="violet" />
            @endisset
            @isset($insights['visit_recommendations'])
                <x-stat-card label="Perlu dikunjungi" :value="number_format(count($insights['visit_recommendations']), 0, ',', '.')" change="Minimal 3 kali tidak hadir dalam 28 hari" icon="map-pin"
                    tone="amber" />
            @endisset
        </div>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(320px,1fr)]">
        {{-- Percakapan --}}
        <section class="card flex min-h-[560px] flex-col overflow-hidden" aria-labelledby="assistant-heading">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <span
                    class="relative flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-sm">
                    <x-icon name="sparkles" class="size-5" />
                    <span class="absolute -bottom-0.5 -right-0.5 size-3 rounded-full border-2 border-white bg-emerald-500"></span>
                </span>
                <div>
                    <h2 id="assistant-heading" class="section-title">Tanya Asisten</h2>
                    <p class="section-subtitle">Berbasis data ·
                        {{ $insights['today'] ?? now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                </div>
            </div>

            <div class="scrollbar-thin max-h-[640px] flex-1 space-y-5 overflow-y-auto bg-slate-50/50 px-4 py-6 sm:px-6" x-data
                x-init="$el.scrollTop = $el.scrollHeight" x-on:livewire:commit.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)" aria-live="polite">
                @forelse ($messages as $message)
                    @if ($message['role'] === 'user')
                        <div class="flex justify-end" wire:key="msg-{{ $loop->index }}">
                            <div class="max-w-[85%]">
                                <div class="rounded-2xl rounded-br-md bg-brand-600 px-4 py-2.5 text-sm leading-6 text-white shadow-sm">
                                    {{ $message['content'] }}</div>
                                <p class="mt-1 text-right text-[11px] text-slate-400">{{ $message['time'] }}</p>
                            </div>
                        </div>
                    @else
                        <div class="flex gap-3" wire:key="msg-{{ $loop->index }}">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                                <x-icon name="sparkles" class="size-4" />
                            </span>
                            <div class="min-w-0 max-w-[88%]">
                                <div
                                    class="whitespace-pre-line rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3 text-sm leading-6 text-slate-700 shadow-card">
                                    {{ $message['content'] }}</div>
                                <p class="mt-1 text-[11px] text-slate-400">Asisten · {{ $message['time'] }}</p>
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="flex h-full flex-col items-center justify-center py-8 text-center">
                        <span
                            class="flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 ring-8 ring-brand-50/50">
                            <x-icon name="sparkles" class="size-7" />
                        </span>
                        <h3 class="mt-5 text-base font-semibold text-slate-900">Apa yang ingin Anda ketahui?</h3>
                        <p class="mt-1 max-w-md text-sm text-slate-500">Pilih contoh pertanyaan di bawah atau tulis pertanyaan Anda sendiri.
                        </p>
                        <div class="mt-6 flex max-w-xl flex-wrap justify-center gap-2">
                            @foreach ($suggestions as $suggestion)
                                <button type="button" wire:click="askSuggestion(@js($suggestion))" wire:loading.attr="disabled"
                                    class="rounded-full border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-sm transition hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700 disabled:opacity-50">
                                    {{ $suggestion }}</button>
                            @endforeach
                        </div>
                    </div>
                @endforelse

                <div wire:loading.flex wire:target="ask,askSuggestion" class="gap-3">
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                        <x-icon name="sparkles" class="size-4" />
                    </span>
                    <div
                        class="flex items-center gap-1.5 rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3.5 shadow-card">
                        <span class="size-1.5 animate-bounce rounded-full bg-slate-400 [animation-delay:-0.3s]"></span>
                        <span class="size-1.5 animate-bounce rounded-full bg-slate-400 [animation-delay:-0.15s]"></span>
                        <span class="size-1.5 animate-bounce rounded-full bg-slate-400"></span>
                        <span class="sr-only">Asisten sedang menyiapkan jawaban</span>
                    </div>
                </div>

                @if ($assistantError !== '')
                    <div role="alert"
                        class="flex gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-6 text-rose-700">
                        <x-icon name="alert" class="mt-1 size-4 shrink-0" />
                        <span>{{ $assistantError }}</span>
                    </div>
                @endif
            </div>

            <form wire:submit="ask" class="border-t border-slate-100 bg-white p-4 sm:px-6">
                <label for="assistant-question" class="sr-only">Pertanyaan Anda</label>
                <div
                    class="flex items-end gap-2 rounded-xl border border-slate-300 bg-white p-2 shadow-sm transition focus-within:border-brand-500 focus-within:ring-4 focus-within:ring-brand-500/15">
                    <textarea id="assistant-question" wire:model="question" rows="1" maxlength="1000"
                        placeholder="Tulis pertanyaan, misalnya: berapa kehadiran bulan lalu?" x-data
                        x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit(); }"
                        x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 160) + 'px'"
                        class="max-h-40 min-h-[40px] flex-1 resize-none !border-0 bg-transparent px-2 py-2 text-sm leading-6 text-slate-800 !shadow-none placeholder:text-slate-400 focus:!ring-0"></textarea>
                    <button type="submit" wire:loading.attr="disabled" wire:target="ask,askSuggestion"
                        class="btn-primary size-10 shrink-0 !p-0" aria-label="Kirim pertanyaan">
                        <x-icon name="send" class="size-4" />
                    </button>
                </div>
                @error('question')
                    <p class="form-error">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-[11px] leading-5 text-slate-400">Tekan Enter untuk mengirim, Shift+Enter untuk baris baru. Asisten hanya
                    membaca data ringkasan dan tidak dapat mengubah data.</p>
            </form>
        </section>

        {{-- Panel samping --}}
        <aside class="space-y-6 xl:sticky xl:top-24">
            @if (!empty($insights['growth_by_month']))
                @php $growthMax = max(1, (int) collect($insights['growth_by_month'])->max('unique_attendees')); @endphp
                <x-card padding="p-0">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Pertumbuhan 6 bulan</h2>
                            <p class="section-subtitle">Orang berbeda yang hadir & anggota baru</p>
                        </div>
                    </div>
                    <div class="space-y-3.5 px-5 py-5 sm:px-6">
                        @foreach ($insights['growth_by_month'] as $month)
                            <div class="grid grid-cols-[64px_minmax(0,1fr)_auto] items-center gap-3">
                                <span class="text-xs font-medium text-slate-500">{{ $month['month'] }}</span>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100"
                                    title="{{ number_format($month['unique_attendees'], 0, ',', '.') }} orang hadir">
                                    <div class="h-full rounded-full bg-brand-500"
                                        style="width: {{ $month['unique_attendees'] > 0 ? max(3, ($month['unique_attendees'] / $growthMax) * 100) : 0 }}%">
                                    </div>
                                </div>
                                <span class="w-24 text-right text-xs tabular-nums text-slate-600"><strong
                                        class="font-semibold text-slate-900">{{ number_format($month['unique_attendees'], 0, ',', '.') }}</strong>
                                    hadir · +{{ $month['new_members'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif

            @isset($insights['visit_recommendations'])
                <x-card padding="p-0">
                    <div class="card-header">
                        <div>
                            <h2 class="section-title">Rekomendasi kunjungan</h2>
                            <p class="section-subtitle">Minimal 3 kali tidak hadir dalam 28 hari</p>
                        </div>
                        @if (Route::has('kunjungan-aj.index'))
                            <a href="{{ route('kunjungan-aj.index') }}" class="btn-icon" aria-label="Kelola kunjungan jemaat">
                                <x-icon name="arrow-up-right" class="size-4" />
                            </a>
                        @endif
                    </div>
                    @if (count($insights['visit_recommendations']) > 0)
                        <ul class="divide-y divide-slate-100">
                            @foreach ($insights['visit_recommendations'] as $recommendation)
                                <li class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span
                                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-50 text-xs font-bold text-amber-700">{{ mb_strtoupper(mb_substr($recommendation['name'], 0, 1)) }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-slate-800">{{ $recommendation['name'] }}</p>
                                            <p class="text-xs text-slate-500">Terakhir {{ $recommendation['last_absence'] }}</p>
                                        </div>
                                    </div>
                                    <x-badge tone="pending">{{ $recommendation['absences'] }}× absen</x-badge>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <x-empty-state title="Tidak ada rekomendasi" description="Belum ada jemaat yang memenuhi kriteria kunjungan."
                            icon="check" class="py-8" />
                    @endif
                </x-card>
            @endisset

            @if (!empty($insights['rules']))
                <details class="card group overflow-hidden" open>
                    <summary
                        class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 sm:px-6 [&::-webkit-details-marker]:hidden">
                        <span class="flex items-center gap-3">
                            <span class="flex size-9 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                <x-icon name="clock" class="size-4" />
                            </span>
                            <span><span class="block text-sm font-semibold text-slate-900">Aturan kenaikan status</span><span
                                    class="mt-0.5 block text-xs text-slate-500">Kriteria yang dijalankan sistem</span></span>
                        </span>
                        <x-icon name="chevron-down" class="size-4 text-slate-400 transition group-open:rotate-180" />
                    </summary>
                    <div class="space-y-4 border-t border-slate-100 px-5 py-5 sm:px-6">
                        @isset($insights['rules']['pendatang_to_simpatisan'])
                            <div class="flex gap-3">
                                <span
                                    class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">1</span>
                                <p class="text-sm leading-6 text-slate-600"><strong class="text-slate-800">Pendatang Baru →
                                        Simpatisan:</strong> {{ $insights['rules']['pendatang_to_simpatisan'] }}</p>
                            </div>
                        @endisset
                        @isset($insights['rules']['simpatisan_to_jemaat_tetap'])
                            <div class="flex gap-3">
                                <span
                                    class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">2</span>
                                <p class="text-sm leading-6 text-slate-600"><strong class="text-slate-800">Simpatisan → Jemaat Tetap:</strong>
                                    {{ $insights['rules']['simpatisan_to_jemaat_tetap'] }}</p>
                            </div>
                        @endisset
                        @isset($insights['rules']['visit_recommendation'])
                            <div class="flex gap-3">
                                <span
                                    class="flex size-7 shrink-0 items-center justify-center rounded-full bg-amber-50 text-xs font-bold text-amber-700">3</span>
                                <p class="text-sm leading-6 text-slate-600"><strong class="text-slate-800">Rekomendasi kunjungan:</strong>
                                    {{ $insights['rules']['visit_recommendation'] }}</p>
                            </div>
                        @endisset
                        @isset($insights['rules']['schedule'])
                            <p class="rounded-lg bg-slate-50 px-3.5 py-3 text-xs leading-5 text-slate-500">
                                {{ $insights['rules']['schedule'] }}</p>
                        @endisset
                    </div>
                </details>
            @endif

            <details class="card group overflow-hidden">
                <summary
                    class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 sm:px-6 [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-3">
                        <span class="flex size-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                            <x-icon name="info" class="size-4" />
                        </span>
                        <span><span class="block text-sm font-semibold text-slate-900">Cara kerja asisten</span><span
                                class="mt-0.5 block text-xs text-slate-500">Agar jawaban akurat dan tidak mengarang</span></span>
                    </span>
                    <x-icon name="chevron-down" class="size-4 text-slate-400 transition group-open:rotate-180" />
                </summary>
                <div class="space-y-3 border-t border-slate-100 px-5 py-5 text-sm leading-6 text-slate-600 sm:px-6">
                    <p><strong class="text-slate-800">Dihitung langsung dari data:</strong> jumlah jemaat, kehadiran per periode (hari ini,
                        minggu ini, bulan lalu, 30 hari terakhir, nama bulan), pendatang baru, kegiatan, ulang tahun, kelas paling aktif,
                        rekomendasi kunjungan, aturan status, dan pencarian nama (contoh: "cari jemaat bernama Budi").</p>
                    <p><strong class="text-slate-800">Pertanyaan lain</strong> dijawab layanan AI cloud hanya dari ringkasan data
                        yang sudah dibatasi (tanpa kontak atau data pribadi). Setiap angka diperiksa ulang; jika tidak sesuai data,
                        jawaban ditolak.</p>
                    <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">Data dibatasi sesuai hak
                        akses{{ ($insights['scope'] ?? '') === 'TIME yang terhubung dengan akun' ? ' dan TIME yang terhubung dengan akun Anda' : '' }}.
                        Asisten tidak dapat mengubah data.</p>
                </div>
            </details>
        </aside>
    </div>
</section>
