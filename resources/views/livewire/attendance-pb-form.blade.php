<section class="page max-w-3xl">
    <a href="{{ url('/admin/attendance-pb') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $attendancePbId ? 'Edit Absensi PB' : 'Absensi PB Baru' }}</h1>
    <form wire:submit="save" class="form-card form-grid">
        <div>
            <label class="form-label">Tanggal</label>
            <input type="date" wire:model="attendance_date" required class="form-control">
        </div>
        <div>
            <label class="form-label">Waktu</label>
            <input type="time" wire:model="attendance_time" required class="form-control">
        </div>
        <div>
            <label class="form-label">Pendatang baru</label>
            <select wire:model="id_anggota" required class="form-control">
                <option value="">Pilih pendatang</option>
                @foreach ($newcomers as $newcomer)
                    <option value="{{ $newcomer->id }}">{{ $newcomer->nama_lengkap }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Jenis absen</label>
            <select wire:model="id_attendance_type" required class="form-control">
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
            <a href="{{ url('/admin/attendance-pb') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
