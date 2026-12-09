<section class="page max-w-4xl">
    <a href="{{ url('/admin/event-registrations') }}"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700">
        <x-icon name="arrow-left" class="size-4" />
        Kembali ke daftar
    </a>
    <h1 class="page-title">{{ $registrationId ? 'Edit Registrasi' : 'Registrasi Kegiatan Baru' }}</h1>
    <form wire:submit="save" enctype="multipart/form-data" class="form-card form-grid">
        <div>
            <label class="form-label">Kegiatan</label>
            <select wire:model="event_id" required class="form-control">
                <option value="">Pilih kegiatan</option>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}">{{ $event->event_title }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Peserta</label>
            <select wire:model.live="id_anggota" class="form-control">
                <option value="">Pilih peserta</option>
                @foreach ($anggotas as $anggota)
                    <option value="{{ $anggota->id }}">{{ $anggota->nama }}</option>
                @endforeach
            </select>
        </div>
        @foreach ([
            ['name', 'Nama'],
            ['email', 'Email'],
            ['telpon', 'Telepon'],
            ['bidang', 'Bidang'],
        ] as [$field, $label])
            <div>
                <label class="form-label">{{ $label }}</label>
                <input wire:model="{{ $field }}" class="form-control">
            </div>
        @endforeach
        <div>
            <label class="form-label">Referensi bidang</label>
            <select wire:model.live="id_bidang" class="form-control">
                <option value="">Pilih bidang</option>
                @foreach ($bidangs as $item)
                    <option value="{{ $item->id }}">{{ $item->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Foto</label>
            <input type="file" wire:model="photo" class="mt-1 block w-full text-sm">
        </div>
        <div class="form-actions sm:col-span-2">
            <a href="{{ url('/admin/event-registrations') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Simpan
            </button>
        </div>
    </form>
</section>
