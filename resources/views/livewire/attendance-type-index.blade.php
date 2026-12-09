<section class="page">
    <div class="page-head">
        <div>
            <h1 class="page-title">Jenis Absen</h1>
            <p class="page-subtitle">QRCode dibuat otomatis saat diperlukan.</p>
        </div>
        <a href="{{ url('/admin/attendance-types/create') }}" class="btn-primary">
            <x-icon name="plus" class="size-4" />
            Jenis Absen Baru
        </a>
    </div>
    <section class="card overflow-hidden">
        <div class="card-toolbar">
            <label for="attendance-type-search" class="sr-only">Cari jenis absen</label>
            <input id="attendance-type-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari jenis absen"
                class="search-input">
        </div>
        @error('delete')
            <p class="alert-error m-4">{{ $message }}</p>
        @enderror
        <div class="table-wrap">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Slug</th>
                        <th>QR Code</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendanceTypes as $type)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $type->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $type->slug }}</td>
                            <td>
                                <button type="button" wire:click="generateQr({{ $type->id }})"
                                    class="font-medium text-slate-700 hover:text-slate-950">Buka QR</button>
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ url('/admin/attendance-types/' . $type->id . '/edit') }}" class="row-action">
                                    <x-icon name="pencil" class="size-3.5" />
                                    Edit
                                </a>
                                <button type="button" wire:click="delete({{ $type->id }})" wire:confirm="Hapus jenis absen ini?"
                                    class="row-action-danger ml-1">
                                    <x-icon name="trash" class="size-3.5" />
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="table-empty">Belum ada jenis absen.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $attendanceTypes->links() }}</div>
    </section>
</section>
