<section class="page max-w-5xl">
    <a href="{{ url('/admin/simpatisans') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $simpatisanId ? 'Edit Simpatisan' : 'Simpatisan Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        @foreach ([
            ['no_ktp', 'No. KTP', 'text'],
            ['nama', 'Nama', 'text'],
            ['tempat_lahir', 'Tempat lahir', 'text'],
            ['tgl_lahir', 'Tanggal lahir', 'date'],
            ['no_telp', 'Telepon', 'tel'],
            ['email', 'Email', 'email'],
            ['pekerjaan', 'Pekerjaan', 'text'],
            ['alamat', 'Alamat', 'text'],
        ] as [$field, $label, $type])
            <div>
                <label class="form-label">{{ $label }}</label>
                @if ($field === 'alamat')
                    <textarea wire:model="{{ $field }}" required class="form-control"></textarea>
                @else
                    <input type="{{ $type }}" wire:model="{{ $field }}" required class="form-control">
                @endif
            </div>
            @endforeach
            @foreach ([
                ['jk', ['Pria', 'Wanita']],
                ['status_nikah', ['Single', 'Menikah', 'Duda / Janda']],
                ['pend_akhir', ['SD', 'SMP', 'SMA/SMK', 'S-1', 'S-2', 'S-3']],
                ['is_time', ['Ya', 'Belum']],
            ] as [$field, $options])
                <fieldset>
                    <legend class="text-sm font-medium text-slate-700">{{ ucfirst(str_replace('_', ' ', $field)) }}</legend>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach ($options as $option)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" wire:model="{{ $field }}" value="{{ $option }}">{{ $option }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <div>
                <label class="form-label">ID TIME</label>
                <input type="number" wire:model="id_time" @disabled($is_time === 'Belum') class="form-control">
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="st_aktif"> Aktif
            </label>
            <div class="form-actions sm:col-span-2">
                <a href="{{ url('/admin/simpatisans') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    Simpan
                </button>
            </div>
    </form>
</section>
