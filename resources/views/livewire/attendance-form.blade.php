<section class="page max-w-3xl">
    <a href="{{ url('/admin/attendances') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $attendanceId ? 'Edit Absensi Jemaat' : 'Absensi Jemaat Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label for="attendance_date" class="form-label">Tanggal</label>
            <input id="attendance_date" type="date" wire:model="attendance_date" required class="form-control">
            @error('attendance_date')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="attendance_time" class="form-label">Waktu</label>
            <input id="attendance_time" type="time" wire:model="attendance_time" required class="form-control">
        </div>
        <div>
            <label for="id_anggota" class="form-label">Jemaat</label>
            <select id="id_anggota" wire:model="id_anggota" required class="form-control">
                <option value="">Pilih jemaat</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}">{{ $anggota->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="id_attendance_type" class="form-label">Jenis absen</label>
            <select id="id_attendance_type" wire:model="id_attendance_type" required class="form-control">
                <option value="">Pilih jenis</option>
                @foreach ($attendanceTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="form-label">Status</label>
            <select id="status" wire:model="status" required class="form-control">
                <option value="Present">Hadir</option>
                <option value="Absent">Tidak hadir</option>
            </select>
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/attendances') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
