<section class="page max-w-5xl">
    <a href="{{ url('/admin/surat-nikah') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $suratNikahId ? 'Edit Surat Nikah' : 'Surat Nikah Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        @foreach ([
            ['nomor', 'Nomor'],
            ['tgl_pernikahan', 'Tanggal pernikahan'],
            ['dilayani_oleh', 'Dilayani oleh'],
            ['tgl_surat', 'Tanggal surat'],
            ['suami', 'Suami'],
            ['lahir_suami', 'Tempat/tanggal lahir suami'],
            ['ayah_suami', 'Ayah suami'],
            ['ibu_suami', 'Ibu suami'],
            ['istri', 'Istri'],
            ['lahir_istri', 'Tempat/tanggal lahir istri'],
            ['ayah_istri', 'Ayah istri'],
            ['ibu_istri', 'Ibu istri'],
        ] as [$field, $label])
            <div>
                <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                <input id="{{ $field }}" type="{{ str_contains($field, 'tgl_') ? 'date' : 'text' }}" wire:model="{{ $field }}"
                    required class="form-control">
                @error($field)
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/surat-nikah') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
