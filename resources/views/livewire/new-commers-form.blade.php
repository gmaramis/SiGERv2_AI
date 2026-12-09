<section class="page max-w-4xl">
    <a href="{{ url('/admin/new-commers') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <div>
        <h1 class="page-title">{{ $newcommersId ? 'Edit Pendatang Baru' : 'Pendatang Baru' }}</h1>
        <p class="page-subtitle">Lengkapi profil untuk memungkinkan kenaikan status otomatis setelah memenuhi aturan kehadiran.</p>
    </div>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">Tanggal datang</label>
            <input type="date" wire:model="tgl_datang" required class="form-control">
            @error('tgl_datang')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="form-label">Nama lengkap</label>
            <input type="text" wire:model="nama_lengkap" required class="form-control">
            @error('nama_lengkap')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="form-label">Tanggal lahir</label>
            <input type="date" wire:model="tgl_lahir" required class="form-control">
        </div>
        <div>
            <label class="form-label">Tempat lahir <span class="text-slate-400">(untuk kenaikan status)</span></label>
            <input type="text" wire:model="tempat_lahir" class="form-control">
        </div>
        <div>
            <label class="form-label">Jenis kelamin <span class="text-slate-400">(untuk kenaikan status)</span></label>
            <select wire:model="jk" class="form-control">
                <option value="">Pilih</option>
                <option value="Pria">Pria</option>
                <option value="Wanita">Wanita</option>
            </select>
        </div>
        <div>
            <label class="form-label">Email <span class="text-slate-400">(untuk kenaikan status)</span></label>
            <input type="email" wire:model="email" class="form-control">
        </div>
        <div>
            <label class="form-label">Nomor telepon</label>
            <input type="tel" wire:model="no_telp" required class="form-control">
        </div>
        <div>
            <label class="form-label">Pekerjaan</label>
            <input type="text" wire:model="pekerjaan" required class="form-control">
        </div>
        <div>
            <label class="form-label">Status pernikahan <span class="text-slate-400">(untuk kenaikan status)</span></label>
            <select wire:model="status_nikah" class="form-control">
                <option value="">Pilih</option>
                <option>Single</option>
                <option>Menikah</option>
                <option>Duda/Janda</option>
            </select>
        </div>
        <div>
            <label class="form-label">Pendidikan terakhir <span class="text-slate-400">(untuk kenaikan status)</span></label>
            <select wire:model="pend_akhir" class="form-control">
                <option value="">Pilih</option>
                @foreach ([
                    'Belum / Tidak Bersekolah',
                    'TK',
                    'SD',
                    'SMP',
                    'SMA/SMK',
                    'D1',
                    'D2',
                    'D3',
                    'D4',
                    'S-1',
                    'S-2',
                    'S-3',
                ] as $education)
                    <option value="{{ $education }}">{{ $education }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Alamat</label>
            <textarea wire:model="alamat" required rows="2" class="form-control"></textarea>
        </div>
        <div>
            <label class="form-label">Apakah ikut TIME?</label>
            <select wire:model.live="is_time" class="form-control">
                <option value="Belum">Belum</option>
                <option value="Ya">Ya</option>
            </select>
        </div>
        @if ($is_time === 'Ya')
            <div>
                <label class="form-label">Kelompok TIME</label>
                <select wire:model="id_time" class="form-control">
                    <option value="">Pilih TIME</option>
                    @foreach ($times as $time)
                        <option value="{{ $time->id }}">{{ $time->nama_time }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="is_layani"> Ingin dilayani?
        </label>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/new-commers') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
