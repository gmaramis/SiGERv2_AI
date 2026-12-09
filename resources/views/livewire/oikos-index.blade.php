<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">OIKOS</h1>
            <p class="page-subtitle">Kelola kebutuhan dan pergumulan OIKOS.</p>
        </div>
        <a href="{{ url('/admin/oikos/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            OIKOS Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau pergumulan" aria-label="Cari OIKOS"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Pergumulan</th>
                        <th>Keterangan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($oikoses as $record)
                        <tr>
                            <td>{{ $record->nama }}</td>
                            <td>{{ ['a' => 'A. Keluarga', 'b' => 'B. Pekerjaan', 'c' => 'C. Keuangan', 'd' => 'D. Penyakit', 'e' => 'E. dll'][$record->pergumulan] ?? $record->pergumulan }}
                            </td>
                            <td>{{ $record->dll ?: '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/oikos/' . $record->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus OIKOS ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada OIKOS.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $oikoses->links() }}</div>
    </section>
</section>
