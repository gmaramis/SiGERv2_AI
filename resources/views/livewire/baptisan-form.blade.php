<section class="page max-w-4xl">
    <a href="{{ url('/admin/baptisans') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $baptisanId ? 'Edit Surat Baptisan' : 'Surat Baptisan Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        @foreach ([
            ['no_suratb', 'Nomor surat', 'text'],
            ['tgl_surat', 'Tanggal surat', 'date'],
            ['tgl_baptis', 'Tanggal baptis', 'date'],
        ] as [$field, $label, $type])
            <div>
                <label class="form-label">{{ $label }}</label>
                <input type="{{ $type }}" wire:model="{{ $field }}" required class="form-control">
            </div>
        @endforeach
        <div>
            <label class="form-label">Anggota</label>
            <select wire:model.live="id_anggota" required class="form-control">
                <option value="">Pilih anggota</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}">{{ $anggota->nama }}</option>
                @endforeach
            </select>
        </div>
        @foreach ([
            ['nama', 'Nama'],
            ['tempat_lahir', 'Tempat lahir'],
            ['tgl_lahir', 'Tanggal lahir'],
        ] as [$field, $label])
            <div>
                <label class="form-label">{{ $label }}</label>
                <input type="{{ $field === 'tgl_lahir' ? 'date' : 'text' }}" wire:model="{{ $field }}" required class="form-control">
            </div>
        @endforeach
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/baptisans') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
