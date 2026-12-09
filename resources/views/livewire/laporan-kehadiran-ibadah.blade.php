<section class="card overflow-hidden" aria-label="Data kehadiran ibadah">
    <form class="grid gap-4 border-b border-slate-100 bg-slate-50/60 p-4 sm:grid-cols-3 sm:px-5" wire:submit.prevent>
        <div>
            <label for="attendance-type" class="form-label">Jenis absen</label>
            <select id="attendance-type" wire:model.live="id_attendance_type" class="form-control">
                <option value="">Semua jenis</option>
                @foreach ($attendanceTypes as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="created-from" class="form-label">Dari tanggal</label>
            <input id="created-from" type="date" wire:model.live="created_from" class="form-control">
        </div>

        <div>
            <label for="created-until" class="form-label">Sampai tanggal</label>
            <input id="created-until" type="date" wire:model.live="created_until" class="form-control">
        </div>
    </form>

    <div class="table-wrap">
        <table class="table-base">
            <thead>
                <tr>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Jenis Absen</th>
                    <th scope="col" class="text-right">Hadir</th>
                    <th scope="col" class="text-right">Tidak Hadir</th>
                    <th scope="col" class="text-right">Total Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="whitespace-nowrap">
                            {{ $row->attendance_date ? \Illuminate\Support\Carbon::parse($row->attendance_date)->locale('id')->translatedFormat('l, d F Y') : '-' }}
                        </td>
                        <td><x-badge tone="brand">{{ $row->attendance_type_name }}</x-badge></td>
                        <td class="text-right font-semibold tabular-nums text-emerald-700">
                            {{ number_format((int) $row->present_total, 0, ',', '.') }}</td>
                        <td class="text-right tabular-nums text-rose-600">{{ number_format((int) $row->absent_total, 0, ',', '.') }}</td>
                        <td class="text-right tabular-nums">{{ number_format((int) $row->total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="table-empty">Belum ada data kehadiran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer">
        {{ $rows->links() }}
    </div>
</section>
