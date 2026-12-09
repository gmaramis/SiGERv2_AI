<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Registrasi Kegiatan</h1>
            <p class="page-subtitle">Kelola peserta kegiatan.</p>
        </div>
        <a href="{{ url('/admin/event-registrations/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Registrasi Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau email" aria-label="Cari registrasi"
                class="search-input">
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kegiatan</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Bidang</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($registrations as $registration)
                        <tr>
                            <td>{{ $registration->event?->event_title ?? '-' }}</td>
                            <td>{{ $registration->name }}</td>
                            <td>{{ $registration->email }}</td>
                            <td>{{ $registration->bidang }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/api/card/' . $registration->id) }}" class="row-action">
                                    <x-icon name="id-card" class="size-3.5" />
                                    ID Card
                                </a>
                                <a href="{{ url('/admin/event-registrations/' . $registration->id . '/edit') }}" class="row-action ml-1">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $registration->id }})" wire:confirm="Hapus registrasi ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty">Belum ada registrasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $registrations->links() }}</div>
    </section>
</section>
