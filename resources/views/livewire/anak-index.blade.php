<section class="page" aria-labelledby="anak-heading">
    <div class="page-head">
        <div>
            <h1 id="anak-heading" class="page-title">Anak</h1>
            <p class="page-subtitle">Kelola data anak dalam keluarga jemaat.</p>
        </div>
        <a href="{{ url('/admin/anaks/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Anak Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <label for="anak-search" class="sr-only">Cari anak</label>
            <input id="anak-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama anak atau keluarga"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Keluarga</th>
                        <th>Anak I</th>
                        <th>Anak II</th>
                        <th>Anak III</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($anaks as $anak)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $anak->pernikahan?->nm_keluarga ?? '-' }}</td>
                            <td>{{ $anak->nama_anak1 ?: '-' }}</td>
                            <td>{{ $anak->nama_anak2 ?: '-' }}</td>
                            <td>{{ $anak->nama_anak3 ?: '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ url('/admin/anaks/' . $anak->id . '/edit') }}"
                                    class="font-medium text-slate-700 hover:text-slate-950">Edit</a>
                                <button type="button" wire:click="delete({{ $anak->id }})" wire:confirm="Hapus data anak ini?"
                                    class="ml-3 font-medium text-rose-600 hover:text-rose-800">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada data anak.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $anaks->links() }}</div>
    </section>
</section>
