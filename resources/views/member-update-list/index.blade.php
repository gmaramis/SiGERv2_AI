@extends('member-update-list.layout')

@section('title', 'Daftar Pengajuan')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Daftar Data Masuk</h1>
            <p class="mt-1 text-sm text-slate-600">Pilih data untuk hapus massal, atau klik <strong>Detail</strong> untuk melihat dan mengubah
                data.</p>
        </div>
        <span class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">Hapus data bersifat
            permanen.</span>
    </div>

    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-4">
        <div class="card block p-5 transition hover:-translate-y-0.5 hover:shadow-raised">
            <p class="text-sm font-medium text-slate-500">Total pengajuan</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $summary['total'] }}</p>
        </div>
        <a href="{{ route('member-update-list.index', ['status' => 'pending']) }}"
            class="card block p-5 transition hover:-translate-y-0.5 hover:shadow-raised">
            <p class="text-sm font-medium text-slate-500">Menunggu diperiksa</p>
            <p class="mt-2 text-3xl font-bold text-amber-600">{{ $summary['pending'] }}</p>
        </a>
        <a href="{{ route('member-update-list.index', ['status' => 'reviewed']) }}"
            class="card block p-5 transition hover:-translate-y-0.5 hover:shadow-raised">
            <p class="text-sm font-medium text-slate-500">Sudah diperiksa</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $summary['reviewed'] }}</p>
        </a>
        <a href="{{ route('member-update-list.index', ['follow_up' => 'kk']) }}"
            class="card block p-5 transition hover:-translate-y-0.5 hover:shadow-raised">
            <p class="text-sm font-medium text-slate-500">
                Perlu Nomor KK
            </p>

            <p class="mt-2 text-3xl font-bold text-orange-600">
                {{ $summary['need_kk'] }}
            </p>
        </a>
        <a href="{{ route('member-update-list.index', ['follow_up' => 'baptisan']) }}"
            class="card block p-5 transition hover:-translate-y-0.5 hover:shadow-raised">
            <p class="text-sm font-medium text-slate-500">
                Belum Dibaptis
            </p>

            <p class="mt-2 text-3xl font-bold text-sky-600">
                {{ $summary['need_baptisan'] }}
            </p>
        </a>
        <a href="{{ route('member-update-list.index', ['follow_up' => 'time']) }}"
            class="card block p-5 transition hover:-translate-y-0.5 hover:shadow-raised">
            <p class="text-sm font-medium text-slate-500">
                Belum TIME
            </p>

            <p class="mt-2 text-3xl font-bold text-violet-600">
                {{ $summary['need_time'] }}
            </p>
        </a>
        <a href="{{ route('member-update-list.index', ['follow_up' => 'anak']) }}"
            class="card block p-5 transition hover:-translate-y-0.5 hover:shadow-raised">
            <p class="text-sm font-medium text-slate-500">
                Memiliki Anak
            </p>

            <p class="mt-2 text-3xl font-bold text-emerald-600">
                {{ $summary['has_children'] }}
            </p>
        </a>
    </div>

    <form method="GET" action="{{ route('member-update-list.index') }}"
        class="card mt-6 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_180px_200px_auto] sm:items-end sm:p-5">
        <div>
            <label for="search" class="form-label">Cari pengajuan</label>
            <input id="search" name="search" type="search" value="{{ $search }}"
                placeholder="Nama, nomor WA, nomor jemaat, atau kode" class="search-input sm:max-w-none">
        </div>
        <div>
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">Semua status</option>
                <option value="pending" @selected($status === 'pending')>Menunggu</option>
                <option value="reviewed" @selected($status === 'reviewed')>Sudah diperiksa</option>
            </select>
        </div>
        <div>
            <label for="follow_up" class="form-label">Tindak lanjut</label>
            <select id="follow_up" name="follow_up" class="form-control">
                <option value="">Semua</option>
                <option value="kk" @selected($followUp === 'kk')>Perlu Nomor KK</option>
                <option value="baptisan" @selected($followUp === 'baptisan')>Belum Dibaptis</option>
                <option value="time" @selected($followUp === 'time')>Belum TIME</option>
                <option value="anak" @selected($followUp === 'anak')>Memiliki Anak</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">
                <x-icon name="search" class="size-4" />
                Cari
            </button>
            <a href="{{ route('member-update-list.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    <form id="bulk-delete-form" method="POST" action="{{ route('member-update-list.bulk-destroy') }}" class="mt-6">
        @csrf
        <div class="card overflow-hidden">
            <div class="card-toolbar justify-between">
                <p id="selected-count" class="text-sm text-slate-500">Belum ada data yang dipilih.</p>
                <button type="submit" id="bulk-delete-button" disabled
                    class="btn-danger-soft btn-sm disabled:cursor-not-allowed disabled:opacity-40">
                    <x-icon name="trash" class="size-3.5" />
                    Hapus data terpilih
                </button>
            </div>

            <div class="table-wrap">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th class="w-10">
                                <input id="select-all" type="checkbox" class="size-4 rounded border-slate-300"
                                    aria-label="Pilih semua data pada halaman ini">
                            </th>
                            <th>Pemohon</th>
                            <th>Kecocokan di SIGER</th>
                            <th>Kontak &amp; keluarga</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($submissions as $submission)
                            @php
                                $childrenCount = is_array($submission->children) ? count($submission->children) : 0;
                                $sentAt = $submission->submitted_at ?? $submission->created_at;
                            @endphp
                            <tr class="align-top">
                                <td class="pt-4">
                                    <input type="checkbox" name="selected[]" value="{{ $submission->id }}"
                                        class="row-checkbox size-4 rounded border-slate-300" aria-label="Pilih {{ $submission->full_name }}">
                                </td>
                                <td class="min-w-[220px]">
                                    <p class="font-semibold text-slate-900">{{ $submission->full_name }}</p>
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $submission->submission_code }}</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Dikirim {{ $sentAt ? $sentAt->locale('id')->translatedFormat('d M Y, H:i') : '—' }}
                                    </p>
                                    <p class="text-xs text-slate-500">No. jemaat diisi: {{ $submission->member_number ?: '—' }}</p>

                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @if ($submission->marital_status === 'Menikah' && blank($submission->no_kk))
                                            <span
                                                class="rounded-md bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/15"
                                                title="Perlu Nomor Kartu Keluarga">Perlu KK</span>
                                        @endif
                                        @if ($submission->status_baptisan === 'Belum')
                                            <span
                                                class="rounded-md bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 ring-1 ring-inset ring-sky-600/15"
                                                title="Belum dibaptis">Belum baptis</span>
                                        @endif
                                        @if ($submission->is_time === 'Belum')
                                            <span
                                                class="rounded-md bg-violet-50 px-1.5 py-0.5 text-[10px] font-semibold text-violet-700 ring-1 ring-inset ring-violet-600/15"
                                                title="Belum tergabung dalam TIME">Belum TIME</span>
                                        @endif
                                        @if ($submission->has_children)
                                            <span
                                                class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/15"
                                                title="Memiliki data anak">Ada anak</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="min-w-[260px]">
                                    @if ($submission->bestMatch)
                                        @php
                                            $score = $submission->bestMatch['score'];
                                            [$matchLabel, $matchClass, $dotClass] = match (true) {
                                                $score >= 140 => [
                                                    'Cocok',
                                                    'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                                    'bg-emerald-500',
                                                ],
                                                $score >= 80 => [
                                                    'Perlu verifikasi',
                                                    'bg-amber-50 text-amber-800 ring-amber-600/20',
                                                    'bg-amber-500',
                                                ],
                                                default => [
                                                    'Kemungkinan rendah',
                                                    'bg-rose-50 text-rose-700 ring-rose-600/20',
                                                    'bg-rose-500',
                                                ],
                                            };
                                        @endphp
                                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                                            <div class="flex items-center justify-between gap-2">
                                                <span
                                                    class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $matchClass }}">
                                                    <span class="size-1.5 rounded-full {{ $dotClass }}"></span>{{ $matchLabel }}
                                                </span>
                                                <span class="text-[11px] font-medium tabular-nums text-slate-500">Skor
                                                    {{ $score }}</span>
                                            </div>
                                            <p class="mt-2 text-sm font-semibold text-slate-800">{{ $submission->bestMatch['anggota']->nama }}
                                            </p>
                                            <p class="text-xs text-slate-500">No. jemaat {{ $submission->bestMatch['anggota']->id }}</p>
                                            @if (count($submission->bestMatch['reasons']) > 0)
                                                <p class="mt-1.5 text-[11px] leading-4 text-slate-500">
                                                    {{ implode(' · ', $submission->bestMatch['reasons']) }}</p>
                                            @endif
                                        </div>
                                    @else
                                        <div class="rounded-lg border border-rose-200 bg-rose-50/70 p-3">
                                            <p class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-700"><span
                                                    class="size-1.5 rounded-full bg-rose-500"></span>Belum ditemukan di SIGER</p>
                                            <p class="mt-1 text-[11px] leading-4 text-rose-600/90">Buka detail lalu gunakan <strong>Tambah
                                                    Jemaat</strong> untuk membuat data baru.</p>
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <p class="flex items-center gap-1.5 text-slate-700">
                                        <x-icon name="phone" class="size-3.5 text-slate-400" />
                                        {{ $submission->phone ?: '—' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $submission->marital_status ?: '—' }} · {{ $childrenCount }}
                                        anak</p>
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($submission->status === 'reviewed')
                                        <x-badge tone="active">Diperiksa</x-badge>
                                    @else
                                        <x-badge tone="pending">Menunggu</x-badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-0.5">
                                        <a href="{{ route('member-update-list.show', ['submission' => $submission->id]) }}"
                                            class="btn-icon text-brand-600 hover:bg-brand-50 hover:text-brand-700" title="Detail"
                                            aria-label="Detail {{ $submission->full_name }}">
                                            <x-icon name="eye" class="size-4" />
                                        </a>
                                        <a href="{{ route('member-update-list.edit', ['submission' => $submission->id]) }}" class="btn-icon"
                                            title="Edit" aria-label="Edit {{ $submission->full_name }}">
                                            <x-icon name="pencil" class="size-4" />
                                        </a>
                                        <button type="button" class="btn-icon hover:bg-rose-50 hover:text-rose-600" title="Hapus"
                                            aria-label="Hapus {{ $submission->full_name }}"
                                            onclick="confirmDelete({{ $submission->id }}, {{ \Illuminate\Support\Js::from((string) $submission->full_name) }}, {{ \Illuminate\Support\Js::from((string) $submission->phone) }})">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="table-empty">Belum ada pengajuan yang sesuai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($submissions->hasPages())
                <div class="card-footer">{{ $submissions->links() }}</div>
            @endif
        </div>
    </form>

    @foreach ($submissions as $submission)
        <form id="delete-{{ $submission->id }}" method="POST"
            action="{{ route('member-update-list.destroy', ['submission' => $submission->id]) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

    <div id="deleteModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink-950/50 p-4 backdrop-blur-sm" role="dialog"
        aria-modal="true" aria-labelledby="deleteModalTitle">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-pop">
            <span class="flex size-11 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                <x-icon name="trash" class="size-5" />
            </span>
            <h2 id="deleteModalTitle" class="mt-4 text-base font-semibold text-slate-900">Hapus pengajuan?</h2>
            <p class="mt-1 text-sm text-slate-500">Data berikut akan dihapus permanen dan tidak dapat dikembalikan.</p>

            <dl class="mt-4 space-y-2 rounded-xl bg-slate-50 p-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Nama jemaat</dt>
                    <dd id="deleteName" class="font-semibold text-slate-800"></dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Nomor WhatsApp</dt>
                    <dd id="deletePhone" class="font-semibold text-slate-800"></dd>
                </div>
            </dl>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button" onclick="closeDeleteModal()" class="btn-secondary">Batal</button>
                <button type="button" onclick="submitDelete()" class="btn-danger">Hapus pengajuan</button>
            </div>
        </div>
    </div>

    <script>
        let deleteFormId = null;
        let bulkDeleteMode = false;

        function confirmDelete(id, name, phone) {

            bulkDeleteMode = false;
            deleteFormId = id;

            document.getElementById('deleteName').textContent = name;
            document.getElementById('deletePhone').textContent = phone;

            const modal = document.getElementById('deleteModal');

            modal.classList.remove('hidden');
            modal.classList.add('flex');

        }

        function confirmBulkDelete(total) {

            bulkDeleteMode = true;

            document.getElementById('deleteName').textContent =
                total + ' Pengajuan Pemutakhiran Data';

            document.getElementById('deletePhone').textContent =
                'Data yang dipilih akan dihapus permanen.';

            const modal = document.getElementById('deleteModal');

            modal.classList.remove('hidden');
            modal.classList.add('flex');

        }

        function closeDeleteModal() {

            const modal = document.getElementById('deleteModal');

            modal.classList.remove('flex');
            modal.classList.add('hidden');

        }

        function submitDelete() {

            if (bulkDeleteMode) {

                document.getElementById('bulk-delete-form').submit();
            } else {

                document.getElementById(
                    'delete-' + deleteFormId
                ).submit();

            }
        }

        (function() {
            const selectAll = document.getElementById('select-all');
            const rowCheckboxes = Array.from(document.querySelectorAll('.row-checkbox'));
            const bulkForm = document.getElementById('bulk-delete-form');
            const bulkDeleteButton = document.getElementById('bulk-delete-button');
            const selectedCount = document.getElementById('selected-count');

            function updateState() {
                const selected = rowCheckboxes.filter((checkbox) => checkbox.checked).length;
                bulkDeleteButton.disabled = selected === 0;
                selectedCount.textContent = selected === 0 ?
                    'Belum ada data yang dipilih.' :
                    selected + ' data dipilih pada halaman ini.';

                if (selectAll) {
                    selectAll.checked = rowCheckboxes.length > 0 && selected === rowCheckboxes.length;
                    selectAll.indeterminate = selected > 0 && selected < rowCheckboxes.length;
                }
            }

            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    rowCheckboxes.forEach((checkbox) => {
                        checkbox.checked = selectAll.checked;
                    });
                    updateState();
                });
            }

            rowCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', updateState));

            bulkForm.addEventListener('submit', function(event) {
                const selected = rowCheckboxes.filter((checkbox) => checkbox.checked).length;
                if (selected === 0) {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();

                confirmBulkDelete(selected);
            });

            updateState();
        })();
    </script>
@endsection
