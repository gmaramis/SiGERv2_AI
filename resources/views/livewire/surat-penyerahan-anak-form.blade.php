<section class="page max-w-4xl">
    <a href="{{ url('/admin/surat-penyerahan-anak') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $recordId ? 'Edit Surat Penyerahan Anak' : 'Surat Penyerahan Anak Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        @foreach ([
            ['nomor', 'Nomor'],
            ['tgl_surat', 'Tanggal surat'],
            ['tgl_penyerahan', 'Tanggal penyerahan'],
            ['pendeta', 'Pendeta'],
            ['nama_anak', 'Nama anak'],
            ['tempat_lahir', 'Tempat lahir'],
            ['tgl_lahir', 'Tanggal lahir'],
            ['nama_ayah', 'Nama ayah'],
            ['nama_ibu', 'Nama ibu'],
        ] as [$field, $label])
            <div>
                <label class="form-label">{{ $label }}</label>
                <input type="{{ str_contains($field, 'tgl_') ? 'date' : 'text' }}" wire:model="{{ $field }}" required
                    class="form-control">
            </div>
        @endforeach
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/surat-penyerahan-anak') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
