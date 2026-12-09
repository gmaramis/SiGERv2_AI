<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Surat Nikah</h1>
            <p class="page-subtitle">Kelola dokumen pernikahan.</p>
        </div>
        <a href="{{ url('/admin/surat-nikah/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Surat Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nomor atau nama pasangan"
                aria-label="Cari surat nikah" class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Suami</th>
                        <th>Istri</th>
                        <th>Tanggal</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suratNikahs as $record)
                        <tr>
                            <td>{{ $record->nomor }}</td>
                            <td>{{ $record->suami }}</td>
                            <td>{{ $record->istri }}</td>
                            <td>{{ $record->tgl_pernikahan }}</td>
                            <td class="whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2"><x-button
                                        href="{{ url('/cetak/surat-nikah/' . $record->id) }}" size="sm"
                                        variant="primary">Cetak</x-button><x-button
                                        href="{{ url('/admin/surat-nikah/' . $record->id . '/edit') }}" size="sm"
                                        variant="secondary">Edit</x-button><x-button type="button" wire:click="delete({{ $record->id }})"
                                        wire:confirm="Hapus surat ini?" size="sm" variant="danger">Hapus</x-button></div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada surat nikah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $suratNikahs->links() }}</div>
    </section>
</section>
