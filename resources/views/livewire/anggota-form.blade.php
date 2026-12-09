<section class="page max-w-5xl" aria-labelledby="anggota-form-heading">
    <a href="{{ url('/admin/anggotas') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <div>
        <h1 id="anggota-form-heading" class="page-title">{{ $anggotaId ? 'Edit Jemaat' : 'Jemaat Baru' }}</h1>
        <p class="page-subtitle">Lengkapi informasi jemaat.</p>
    </div>
    <form wire:submit="save" class="form-card space-y-6">
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ([
                ['no_ktp', 'No. KTP', 'text'],
                ['nama', 'Nama', 'text'],
                ['tempat_lahir', 'Tempat lahir', 'text'],
                ['tgl_lahir', 'Tanggal lahir', 'date'],
                ['no_telp', 'Nomor telepon', 'tel'],
                ['email', 'Email', 'email'],
                ['pekerjaan', 'Pekerjaan', 'text'],
            ] as [$field, $label, $type])
                <div>
                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                    <input id="{{ $field }}" type="{{ $type }}" wire:model="{{ $field }}"
                        @if ($field !== 'no_ktp') required @endif class="form-control">
                    @error($field)
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
            <div class="sm:col-span-2">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea id="alamat" wire:model="alamat" required rows="3" class="form-control"></textarea>
                @error('alamat')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid gap-5 border-t border-slate-200 pt-5 sm:grid-cols-2">
            @foreach ([
                ['jk', 'Jenis kelamin', ['Pria', 'Wanita']],
                ['status_nikah', 'Status nikah', ['Single', 'Menikah', 'Duda/Janda']],
                ['pend_akhir', 'Pendidikan terakhir', ['SD', 'SMP', 'SMA/SMK', 'S-1', 'S-2', 'S-3']],
                ['stat_anggota', 'Status anggota', ['Jemaat Tetap', 'Simpatisan']],
                ['is_time', 'Mengikuti TIME', ['Ya', 'Belum']],
            ] as [$field, $label, $options])
                <fieldset>
                    <legend class="form-label">{{ $label }}</legend>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach ($options as $option)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="radio" wire:model.live="{{ $field }}" value="{{ $option }}"
                                    class="border-slate-300 text-slate-900 focus:ring-slate-400">{{ $option }}
                            </label>
                        @endforeach
                    </div>
                    @error($field)
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </fieldset>
            @endforeach
            <div>
                <label for="id_time" class="form-label">TIME</label>
                <select id="id_time" wire:model="id_time" @disabled($is_time === 'Belum') class="form-control">
                    <option value="">Pilih TIME</option>
                    @foreach ($times as $time)
                        <option value="{{ $time->id }}">{{ $time->nama_time }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700 sm:col-span-2">
                <input type="checkbox" wire:model="st_aktif" class="rounded border-slate-300 text-slate-900 focus:ring-slate-400"> Aktif
            </label>
            <div class="sm:col-span-2"><span class="form-label">Kelas</span>
                <div class="mt-2 grid gap-2 sm:grid-cols-3">
                    @foreach ($kelasOptions as $kelasOption)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="kelas" value="{{ $kelasOption->id }}"
                                class="rounded border-slate-300 text-slate-900 focus:ring-slate-400">{{ $kelasOption->nama }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ url('/admin/anggotas') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
