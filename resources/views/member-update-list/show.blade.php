@extends('member-update-list.layout')

@section('title', 'Detail Pengajuan')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('member-update-list.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">← Kembali ke
                daftar</a>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">
                {{ $submission->nama }}
            </h2>
            <p class="mt-1 font-mono text-sm text-slate-500">{{ $submission->submission_code }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($submission->status === 'reviewed')
                <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-sm font-semibold text-emerald-800">Sudah diperiksa</span>
            @else
                <span class="rounded-full bg-amber-100 px-3 py-1.5 text-sm font-semibold text-amber-800">Menunggu diperiksa</span>
            @endif
            <a href="{{ route('member-update-list.edit', $submission) }}"
                class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Edit data</a>

            @if ($submission->bestMatch)
                <a href="#comparison" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Review Sinkronisasi
                </a>
            @else
                <form method="POST" action="{{ route('member-update-list.sync-create', $submission) }}"
                    onsubmit="return confirm('Tambahkan pengajuan ini sebagai Jemaat Baru?');">

                    @csrf

                    <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">

                        Tambah Sebagai Jemaat Baru

                    </button>

                </form>
            @endif
            <form method="POST" action="{{ route('member-update-list.destroy', $submission) }}"
                onsubmit="return confirm('Hapus pengajuan ini? Tindakan ini tidak dapat dibatalkan.');">
                @csrf
                @method('DELETE')
                <button type="submit"
                    class="rounded-xl border border-rose-300 bg-white px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">Hapus
                </button>
            </form>
        </div>
    </div>


    @if ($submission->bestMatch)

        <section id="comparison" class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50 p-6">

            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-slate-900">Review Sinkronisasi Data</h3>
                    <p class="mt-1 text-sm text-slate-600">Verifikasi data SIGER dengan data pengajuan sebelum sinkronisasi.</p>
                </div>

                <span class="rounded-full bg-indigo-100 px-3 py-1 text-sm font-semibold text-indigo-700">
                    No. Jemaat {{ $submission->bestMatch['anggota']->id }}
                </span>
            </div>

            <form method="POST" action="{{ route('member-update-list.sync-update', $submission) }}">
                @csrf

                <input type="hidden" name="anggota_id" value="{{ $submission->bestMatch['anggota']->id }}">

                <div class="mt-5 overflow-hidden rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-100">
                            <tr>
                                <th class="w-16 px-3 py-3 text-center">Update</th>
                                <th class="px-4 py-3 text-left">Field</th>
                                <th class="px-4 py-3 text-left">SIGER</th>
                                <th class="px-4 py-3 text-left">Pengajuan</th>
                                <th class="w-32 px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($comparison as $item)
                                <tr>
                                    <td class="px-3 py-3 text-center">
                                        @if ($item['changed'])
                                            <input type="checkbox" name="selected_fields[]" value="{{ $item['field'] }}"
                                                @checked(filled($item['new']))>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-medium">{{ $item['label'] }}</td>
                                    <td class="px-4 py-3">{{ $item['old'] ?: '—' }}</td>
                                    <td class="px-4 py-3">{{ $item['new'] ?: '—' }}</td>

                                    <td class="px-4 py-3 text-center">

                                        @if ($item['changed'])
                                            <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-700">
                                                Berubah
                                            </span>
                                        @else
                                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">
                                                Sama
                                            </span>
                                        @endif

                                    </td>

                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 flex justify-end">
                    @if ($submission->status === 'reviewed')
                        <button type="button" disabled
                            class="cursor-not-allowed rounded-xl bg-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-500">
                            ✓ Sudah Disinkronkan
                        </button>
                    @else
                        <button type="submit"
                            class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                            Sinkronkan ke SIGER
                        </button>
                    @endif
                </div>

            </form>

        </section>

    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">

            <h3 class="text-lg font-bold text-slate-900">
                Identitas Jemaat
            </h3>

            <dl class="mt-4 divide-y divide-slate-100 text-sm">

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Nomor Jemaat</dt>
                    <dd class="col-span-2">{{ $submission->member_number ?: '—' }}</dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Nama Lengkap</dt>
                    <dd class="col-span-2 font-semibold">
                        {{ $submission->nama }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Jenis Kelamin</dt>
                    <dd class="col-span-2">
                        {{ $submission->jk ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Tempat Lahir</dt>
                    <dd class="col-span-2">
                        {{ $submission->tempat_lahir ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Tanggal Lahir</dt>
                    <dd class="col-span-2">
                        {{ optional($submission->birth_date)->format('d F Y') ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Alamat</dt>
                    <dd class="col-span-2 whitespace-pre-line">
                        {{ $submission->alamat ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">WhatsApp</dt>
                    <dd class="col-span-2">
                        {{ $submission->phone ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Email</dt>
                    <dd class="col-span-2">
                        {{ $submission->email ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Pekerjaan</dt>
                    <dd class="col-span-2">
                        {{ $submission->pekerjaan ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Pendidikan</dt>
                    <dd class="col-span-2">
                        {{ $submission->pend_akhir ?: '—' }}
                    </dd>
                </div>

            </dl>

        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">

            <h3 class="text-lg font-bold text-slate-900">
                Data Keanggotaan
            </h3>

            <dl class="mt-4 divide-y divide-slate-100 text-sm">

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Status Jemaat</dt>
                    <dd class="col-span-2">
                        {{ $submission->stat_anggota ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">TIME</dt>
                    <dd class="col-span-2">
                        {{ $submission->time?->nama_time ?? 'Belum bergabung TIME' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Status Baptisan</dt>
                    <dd class="col-span-2">
                        {{ $submission->status_baptisan }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Tanggal Baptisan</dt>
                    <dd class="col-span-2">
                        {{ optional($submission->tgl_baptisan)->format('d F Y') ?: 'Belum diisi' }}
                    </dd>
                </div>

            </dl>

            <hr class="my-6">

            <h3 class="text-lg font-bold text-slate-900">
                Data Pernikahan
            </h3>

            <dl class="mt-4 divide-y divide-slate-100 text-sm">

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Status</dt>
                    <dd class="col-span-2">
                        {{ $submission->marital_status }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Nomor Kartu Keluarga</dt>
                    <dd class="col-span-2">
                        {{ $submission->no_kk ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Nama Pasangan</dt>
                    <dd class="col-span-2">
                        {{ $submission->nm_pasangan ?: '—' }}
                    </dd>
                </div>

                <div class="grid grid-cols-3 gap-3 py-3">
                    <dt class="font-medium text-slate-500">Tanggal Pernikahan</dt>
                    <dd class="col-span-2">
                        {{ optional($submission->tgl_nikah)->format('d F Y') ?: 'Belum diisi' }}
                    </dd>
                </div>

            </dl>

        </section>
    </div>

    <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">

        <h3 class="text-lg font-bold text-slate-900">
            Data Anak
        </h3>

        @if ($submission->has_children && !empty($submission->children))

            <ol class="mt-4 list-decimal space-y-2 pl-6">

                @foreach ($submission->children as $anak)
                    <li class="text-slate-800">

                        {{ $anak }}

                    </li>
                @endforeach

            </ol>
        @else
            <p class="mt-3 text-sm text-slate-500">

                Tidak ada data anak yang diisi.

            </p>

        @endif

    </section>

    @if ($submission->notes)
        <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-lg font-bold text-slate-900">Catatan Jemaat</h3>
            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $submission->notes }}</p>
        </section>
    @endif

    <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">

        <h3 class="text-lg font-bold text-slate-900">
            Informasi Pengajuan
        </h3>

        <dl class="mt-4 divide-y divide-slate-100 text-sm">

            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">
                    Kode Pengajuan
                </dt>
                <dd class="col-span-2 font-mono">
                    {{ $submission->submission_code }}
                </dd>
            </div>

            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">
                    Status
                </dt>
                <dd class="col-span-2">

                    @switch($submission->status)
                        @case('pending')
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                Menunggu Verifikasi
                            </span>
                        @break

                        @case('reviewed')
                            <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800">
                                Sudah Direview
                            </span>
                        @break

                        @case('approved')
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                                Approved
                            </span>
                        @break

                        @case('rejected')
                            <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">
                                Ditolak
                            </span>
                        @break

                        @default
                            {{ ucfirst($submission->status) }}
                    @endswitch

                </dd>
            </div>

            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">
                    Tanggal Submit
                </dt>
                <dd class="col-span-2">
                    {{ optional($submission->submitted_at ?? $submission->created_at)->format('d F Y H:i') }}
                </dd>
            </div>

            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">
                    IP Address
                </dt>
                <dd class="col-span-2">
                    {{ $submission->ip_address ?? '—' }}
                </dd>
            </div>

            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">
                    Browser
                </dt>
                <dd class="col-span-2 break-all text-xs">
                    {{ $submission->user_agent ?? '—' }}
                </dd>
            </div>

        </dl>

    </section>
@endsection
