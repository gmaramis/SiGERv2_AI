<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Sertifikat Kegiatan</h1>
            <p class="page-subtitle">Kelola sertifikat peserta kegiatan.</p>
        </div>
        <a href="{{ url('/admin/event-certificates/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Sertifikat Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nomor atau nama" aria-label="Cari sertifikat"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Nama</th>
                        <th>Event</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($certificates as $certificate)
                        <tr>
                            <td>{{ $certificate->nomor }}</td>
                            <td>{{ $certificate->event_registration?->name ?? '-' }}</td>
                            <td>{{ $certificate->event_registration?->event?->event_title ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2"><x-button
                                        href="{{ url('/api/certificate/' . $certificate->event_registration_id) }}"
                                        size="sm">Download</x-button><x-button
                                        href="{{ url('/admin/event-certificates/' . $certificate->id . '/edit') }}" size="sm"
                                        variant="secondary">Edit</x-button><x-button type="button"
                                        wire:click="delete({{ $certificate->id }})" wire:confirm="Hapus sertifikat ini?" size="sm"
                                        variant="danger">Hapus</x-button></div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada sertifikat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $certificates->links() }}</div>
    </section>
</section>
