<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Surat Penyerahan Anak</h1>
            <p class="page-subtitle">Kelola dokumen penyerahan anak.</p>
        </div>
        <a href="{{ url('/admin/surat-penyerahan-anak/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Surat Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nomor atau nama anak" aria-label="Cari surat"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Anak</th>
                        <th>Orang tua</th>
                        <th>Penyerahan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>{{ $record->nomor }}</td>
                            <td>{{ $record->nama_anak }}</td>
                            <td>{{ $record->nama_ayah }} / {{ $record->nama_ibu }}</td>
                            <td>{{ $record->tgl_penyerahan }}</td>
                            <td class="whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2"><x-button
                                        href="{{ url('/cetak/surat-penyerahan-anak/' . $record->id) }}" size="sm"
                                        variant="primary">Cetak</x-button><x-button
                                        href="{{ url('/admin/surat-penyerahan-anak/' . $record->id . '/edit') }}" size="sm"
                                        variant="secondary">Edit</x-button><x-button type="button" wire:click="delete({{ $record->id }})"
                                        wire:confirm="Hapus surat ini?" size="sm" variant="danger">Hapus</x-button></div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada surat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $records->links() }}</div>
    </section>
</section>
