@php
    $memberCounts = [
        'Jemaat Tetap' => \App\Models\Anggota::where('stat_anggota', 'Jemaat Tetap')->count(),
        'Simpatisan' => \App\Models\Anggota::where('stat_anggota', 'Simpatisan')->count(),
    ];
@endphp

<section class="page" aria-labelledby="anggota-heading" x-data="{ deletingId: null, deletingName: '' }">
    <x-page-header title="Jemaat" description="Kelola data jemaat dan simpatisan GSJA Kairos Manado." :breadcrumbs="[['label' => 'Dashboard', 'url' => route('admin.dashboard')], ['label' => 'Data Jemaat'], ['label' => 'Jemaat']]">
        <x-slot:actions>
            <x-button href="{{ route('anggotas.create') }}">
                <x-icon name="plus" class="size-4" />
                Jemaat Baru</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="inline-flex max-w-full gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1" role="tablist" aria-label="Jenis keanggotaan">
        @foreach ($memberCounts as $option => $count)
            <button type="button" role="tab" aria-selected="{{ $status === $option ? 'true' : 'false' }}"
                wire:click="setStatus('{{ $option }}')" @class([
                    'inline-flex shrink-0 items-center gap-2 rounded-md px-3.5 py-2 text-sm font-medium transition duration-150',
                    'bg-white text-brand-800 shadow-sm' => $status === $option,
                    'text-slate-600 hover:text-slate-900' => $status !== $option,
                ])>
                {{ $option }}
                <span @class([
                    'rounded px-1.5 py-0.5 text-[11px] tabular-nums',
                    'bg-brand-50 text-brand-800' => $status === $option,
                    'bg-slate-200 text-slate-600' => $status !== $option,
                ])>{{ number_format($count) }}</span>
            </button>
        @endforeach
    </div>

    <x-card padding="p-0" class="overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div class="relative w-full sm:max-w-sm">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <label for="anggota-search" class="sr-only">Cari jemaat</label>
                <input id="anggota-search" type="search" wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, email, atau telepon"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20">
            </div>
            <span class="text-xs text-slate-500">{{ $status }} <span class="mx-1 text-slate-300">/</span>
                {{ number_format($anggotas->total()) }} data</span>
        </div>

        @if ($errors->has('delete'))
            <div class="border-b border-rose-200 bg-rose-50 px-6 py-3 text-sm text-rose-700" role="alert">{{ $errors->first('delete') }}
            </div>
        @endif

        <div class="table-wrap" wire:loading.class="opacity-50" wire:target="search,setStatus">
            <table class="table-base">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5">Nama Jemaat</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5">Kontak</th>
                        <th scope="col" class="hidden whitespace-nowrap px-4 py-3.5 2xl:table-cell">Jenis Kelamin</th>
                        <th scope="col" class="hidden whitespace-nowrap px-4 py-3.5 2xl:table-cell">Keanggotaan</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5">Status</th>
                        <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($anggotas as $anggota)
                        <tr wire:key="anggota-{{ $anggota->id }}" class="transition duration-150 hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-800 ring-1 ring-inset ring-brand-700/10">{{ mb_substr($anggota->nama, 0, 1) }}</span>
                                    <span>
                                        <span class="block font-semibold text-slate-900">{{ $anggota->nama }}</span>
                                        <span
                                            class="mt-0.5 block text-xs text-slate-500">{{ $anggota->tempat_lahir ?: 'Data jemaat' }}{{ $anggota->tgl_lahir ? ', ' . \Illuminate\Support\Carbon::parse($anggota->tgl_lahir)->format('d M Y') : '' }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="space-y-1.5">
                                    @if ($anggota->email)
                                        <span class="flex items-center gap-2 text-slate-700">
                                            <x-icon name="mail" class="size-3.5 text-slate-400" />
                                            {{ $anggota->email }}</span>
                                    @endif
                                    @if ($anggota->no_telp)
                                        <span class="flex items-center gap-2 text-xs text-slate-500">
                                            <x-icon name="phone" class="size-3.5 text-slate-400" />
                                            {{ $anggota->no_telp }}</span>
                                    @endif
                                    @if (!$anggota->email && !$anggota->no_telp)
                                        <span class="text-xs text-slate-400">Belum ada kontak</span>
                                    @endif
                                </div>
                            </td>
                            <td class="hidden whitespace-nowrap px-4 py-3.5 text-slate-600 2xl:table-cell">{{ $anggota->jk ?: '—' }}</td>
                            <td class="hidden whitespace-nowrap px-4 py-3.5 text-slate-600 2xl:table-cell">{{ $anggota->stat_anggota }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                @if ($anggota->st_aktif)
                                    <x-badge tone="active">Aktif</x-badge>
                                @else
                                    <x-badge tone="inactive">Nonaktif</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('anggotas.edit', $anggota->id) }}" aria-label="Edit {{ $anggota->nama }}"
                                        title="Edit"
                                        class="flex size-9 items-center justify-center rounded-lg p-2 text-slate-500 transition duration-150 hover:bg-brand-50 hover:text-brand-700">
                                        <x-icon name="pencil" class="size-4" />
                                    </a>
                                    <button type="button" aria-label="Hapus {{ $anggota->nama }}" title="Hapus"
                                        x-on:click="deletingId = {{ $anggota->id }}; deletingName = @js($anggota->nama)"
                                        class="flex size-9 items-center justify-center rounded-lg p-2 text-slate-500 transition duration-150 hover:bg-rose-50 hover:text-rose-700">
                                        <x-icon name="trash" class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-2"><x-empty-state title="Jemaat tidak ditemukan"
                                    description="Coba ubah kata pencarian atau pilih kategori keanggotaan lain." icon="users" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($anggotas->hasPages())
            <div class="card-footer">{{ $anggotas->links() }}</div>
        @endif
    </x-card>

    <div x-cloak x-show="deletingId !== null" x-on:keydown.escape.window="deletingId = null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" role="dialog" aria-modal="true"
        aria-labelledby="delete-dialog-title">
        <div x-on:click.outside="deletingId = null" class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <span class="flex size-11 items-center justify-center rounded-full bg-rose-50 text-rose-700">
                <x-icon name="trash" class="size-5" />
            </span>
            <h2 id="delete-dialog-title" class="mt-4 text-base font-semibold text-slate-900">Hapus data jemaat?</h2>
            <p class="mt-2 text-sm leading-6 text-slate-500">Data <span class="font-medium text-slate-700" x-text="deletingName"></span>
                akan dihapus. Tindakan ini tidak dapat dibatalkan.</p>
            <div class="mt-6 flex justify-end gap-2">
                <x-button variant="secondary" x-on:click="deletingId = null">Batal</x-button>
                <x-button variant="danger" x-on:click="$wire.delete(deletingId); deletingId = null">Hapus jemaat</x-button>
            </div>
        </div>
    </div>
</section>
