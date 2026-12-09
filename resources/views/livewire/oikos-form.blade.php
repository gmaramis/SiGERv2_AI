<section class="page max-w-2xl">
    <a href="{{ url('/admin/oikos') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $oikosId ? 'Edit OIKOS' : 'OIKOS Baru' }}</h1>
    <form wire:submit="save" class="form-card space-y-5">
        <div>
            <label class="form-label">Anggota (opsional)</label>
            <select wire:model.live="id_anggota" class="form-control">
                <option value="">Bukan anggota</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}">{{ $anggota->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Nama OIKOS</label>
            <input wire:model="nama" required maxlength="255" class="form-control">
        </div>
        <fieldset>
            <legend class="form-label">Kebutuhan dan pergumulan</legend>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ([
                    'a' => 'Keluarga',
                    'b' => 'Pekerjaan',
                    'c' => 'Keuangan',
                    'd' => 'Penyakit',
                    'e' => 'Lainnya',
                ] as $value => $label)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" wire:model.live="pergumulan" value="{{ $value }}">{{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        @if ($pergumulan === 'e')
            <div>
                <label class="form-label">Keterangan lainnya</label>
                <textarea wire:model="dll" maxlength="255" class="form-control"></textarea>
            </div>
        @endif
        <div class="form-actions">
            <a href="{{ url('/admin/oikos') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
