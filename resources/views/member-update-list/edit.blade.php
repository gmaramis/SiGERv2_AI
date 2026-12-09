<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Pemutakhiran Data Jemaat</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css'])
    <script defer src="https://unpkg.com/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>

<body class="siger-public min-h-screen bg-[#f5f7fb] text-slate-900 antialiased">
    <main class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 lg:py-12">
        <section class="overflow-hidden rounded-2xl bg-white shadow-raised ring-1 ring-slate-200/80">
            <header class="relative overflow-hidden bg-ink-950 px-6 py-8 text-white sm:px-10">
                <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-brand-500/25 blur-3xl"></div>
                <img src="{{ asset('images/logo.png') }}" alt="Logo GSJA Kairos Manado"
                    class="relative mb-5 size-12 rounded-xl bg-white p-1.5">
                {{-- Ganti nama gereja di bawah ini sesuai kebutuhan. --}}
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-brand-300">GSJA KAIROS MANADO</p>
                <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Edit Pengajuan Pemutakhiran Data Jemaat</h1>
                <p class="mt-3 text-base font-semibold text-brand-300">
                    {{ $submission->nama }}
                </p>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-200 sm:text-base">
                    Periksa dan koreksi data pengajuan sebelum disetujui dan diperbarui ke data jemaat.
                </p>
            </header>

            <form method="POST" action="{{ route('member-update-list.update', $submission) }}" class="space-y-8 px-6 py-8 sm:px-10"
                x-data="memberUpdateForm({
                    maritalStatus: @js(old('marital_status', $submission->marital_status ?? 'Single')),
                    hasChildren: @js(old('has_children', $submission->has_children ? '1' : '0')),
                    statusBaptisan: @js(old('status_baptisan', $submission->status_baptisan ?? 'Belum')),
                    children: @js(old('children', $submission->children ?? [])),
                })">
                @csrf
                @method('PUT')

                {{-- Honeypot anti-spam: tetap tersembunyi dari pengguna normal. --}}
                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                @if ($errors->any())
                    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <p class="font-semibold">Mohon periksa kembali isian Anda.</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <section aria-labelledby="identity-heading">

                    <div class="mb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-600">Bagian 1</p>
                        <h2 id="identity-heading" class="text-xl font-bold">
                            Identitas Jemaat
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Mohon isi sesuai data yang sebenarnya.
                        </p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-semibold">
                                Nomor Jemaat
                            </label>

                            <input type="text" name="member_number" value="{{ old('member_number', $submission->member_number) }}"
                                class="form-input" placeholder="Kosongkan bila tidak tahu">

                            <p class="field-help">
                                Kosongkan bila Anda tidak tahu nomor jemaat anda.
                            </p>
                        </div>

                        <div class="sm:col-span-2">

                            <label class="mb-2 block text-sm font-semibold">
                                Nama Lengkap
                                <span class="text-red-600">*</span>
                            </label>

                            <input type="text" name="nama" value="{{ old('nama', $submission->nama) }}" required class="form-input">

                            @error('nama')
                                <p class="field-error">{{ $message }}</p>
                            @enderror

                        </div>

                        <div>

                            <label class="mb-2 block text-sm font-semibold">
                                Jenis Kelamin
                                <span class="text-red-600">*</span>
                            </label>

                            <select name="jk" required class="form-input">

                                <option value="">Pilih</option>

                                <option value="Pria" @selected(old('jk', $submission->jk) == 'Pria')>
                                    Pria
                                </option>

                                <option value="Wanita" @selected(old('jk', $submission->jk) == 'Wanita')>
                                    Wanita
                                </option>

                            </select>

                        </div>

                        <div>

                            <label class="mb-2 block text-sm font-semibold">
                                Tempat Lahir
                                <span class="text-red-600">*</span>
                            </label>

                            <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $submission->tempat_lahir) }}" required
                                class="form-input">

                        </div>

                        <div>

                            <label class="mb-2 block text-sm font-semibold">
                                Tanggal Lahir
                                <span class="text-red-600">*</span>
                            </label>

                            <input type="date" name="birth_date"
                                value="{{ old('birth_date', optional($submission->birth_date)->format('Y-m-d')) }}"
                                max="{{ $today }}" required class="form-input">

                        </div>

                        <div>

                            <label class="mb-2 block text-sm font-semibold">
                                Nomor HP
                                <span class="text-red-600">*</span>
                            </label>

                            <input type="text" name="phone" value="{{ old('phone', $submission->phone) }}" required
                                class="form-input">

                        </div>

                        <div class="sm:col-span-2">

                            <label class="mb-2 block text-sm font-semibold">
                                Email
                            </label>

                            <input type="email" name="email" value="{{ old('email', $submission->email) }}" class="form-input">

                        </div>

                        <div class="sm:col-span-2">

                            <label class="mb-2 block text-sm font-semibold">
                                Alamat
                                <span class="text-red-600">*</span>
                            </label>

                            <textarea name="alamat" rows="3" required class="form-input">{{ old('alamat', $submission->alamat) }}</textarea>

                        </div>

                        <div>

                            <label class="mb-2 block text-sm font-semibold">
                                Pendidikan Terakhir
                            </label>

                            <select name="pend_akhir" class="form-input">

                                <option value="">Pilih</option>

                                <option value="SD" @selected(old('pend_akhir', $submission->pend_akhir) == 'SD')>SD</option>

                                <option value="SMP" @selected(old('pend_akhir', $submission->pend_akhir) == 'SMP')>SMP</option>

                                <option value="SMA/SMK" @selected(old('pend_akhir', $submission->pend_akhir) == 'SMA/SMK')>
                                    SMA / SMK
                                </option>

                                <option value="S-1" @selected(old('pend_akhir', $submission->pend_akhir) == 'S-1')>S-1</option>

                                <option value="S-2" @selected(old('pend_akhir', $submission->pend_akhir) == 'S-2')>S-2</option>

                                <option value="S-3" @selected(old('pend_akhir', $submission->pend_akhir) == 'S-3')>S-3</option>

                            </select>

                        </div>

                        <div>

                            <label class="mb-2 block text-sm font-semibold">
                                Pekerjaan
                            </label>

                            <input type="text" name="pekerjaan" value="{{ old('pekerjaan', $submission->pekerjaan) }}"
                                class="form-input">

                        </div>

                    </div>

                </section>

                <hr class="border-slate-200">

                <section aria-labelledby="church-heading">

                    <div class="mb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-600">Bagian 2</p>
                        <h2 id="church-heading" class="text-xl font-bold">
                            Data Keanggotaan Jemaat
                        </h2>

                        <p class="mt-1 text-sm text-slate-600">
                            Lengkapi informasi keanggotaan dan pelayanan.
                        </p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">

                        {{-- STATUS JEMAAT --}}

                        <div>

                            <label class="mb-2 block text-sm font-semibold">
                                Status Jemaat
                                <span class="text-red-600">*</span>
                            </label>

                            <select name="stat_anggota" required class="form-input">

                                <option value="">Pilih Status</option>

                                <option value="Jemaat Tetap" @selected(old('stat_anggota', $submission->stat_anggota) == 'Jemaat Tetap')>
                                    Jemaat Tetap
                                </option>

                                <option value="Simpatisan" @selected(old('stat_anggota', $submission->stat_anggota) == 'Simpatisan')>
                                    Simpatisan
                                </option>

                            </select>

                        </div>

                        {{-- TIME --}}

                        <div>

                            <label class="mb-2 block text-sm font-semibold">
                                TIME
                            </label>

                            <select name="id_time" class="form-input">

                                <option value="">
                                    Belum bergabung TIME
                                </option>

                                @foreach ($times as $time)
                                    <option value="{{ $time->id }}" @selected(old('id_time', $submission->id_time) == $time->id)>

                                        {{ $time->nama_time }}

                                    </option>
                                @endforeach

                            </select>

                            <p class="mt-1 text-xs text-slate-500">
                                Bila belum tergabung dalam TIME, biarkan pilihan pertama.
                            </p>

                        </div>

                        {{-- STATUS BAPTISAN --}}

                        <div class="sm:col-span-2">

                            <label class="mb-2 block text-sm font-semibold">
                                Status Baptisan
                                <span class="text-red-600">*</span>
                            </label>

                            <div class="flex flex-wrap gap-3">

                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-4 py-3">

                                    <input type="radio" name="status_baptisan" value="Sudah" x-model="statusBaptisan"
                                        @checked(old('status_baptisan', $submission->status_baptisan) == 'Sudah')>

                                    Sudah Dibaptis

                                </label>

                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-4 py-3">

                                    <input type="radio" name="status_baptisan" value="Belum" x-model="statusBaptisan"
                                        @checked(old('status_baptisan', $submission->status_baptisan) == 'Belum')>

                                    Belum Dibaptis

                                </label>

                            </div>

                        </div>

                        {{-- TANGGAL BAPTISAN --}}

                        <div x-show="statusBaptisan=='Sudah'" x-transition>

                            <label class="mb-2 block text-sm font-semibold">

                                Tanggal Baptisan

                            </label>

                            <input type="date" name="tgl_baptisan"
                                value="{{ old('tgl_baptisan', optional($submission->tgl_baptisan)->format('Y-m-d')) }}"
                                max="{{ $today }}" class="form-input">

                            <p class="field-help">
                                Kosongkan bila Anda tidak mengingat tanggal baptisan.
                            </p>
                        </div>

                    </div>

                </section>

                <hr class="border-slate-200">

                <section aria-labelledby="marriage-heading">

                    <div class="mb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-600">
                            Bagian 3
                        </p>

                        <h2 id="marriage-heading" class="text-xl font-bold">

                            Data Pernikahan

                        </h2>

                        <p class="mt-1 text-sm text-slate-600">
                            Isi sesuai keadaan saat ini.
                        </p>

                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">

                        <div class="sm:col-span-2">

                            <label class="mb-2 block text-sm font-semibold">

                                Status Pernikahan
                                <span class="text-red-600">*</span>

                            </label>

                            <div class="grid gap-3 sm:grid-cols-3">

                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-4 py-3">

                                    <input type="radio" name="marital_status" value="Single" x-model="maritalStatus"
                                        @checked(old('marital_status', $submission->marital_status) == 'Single')>

                                    Single

                                </label>

                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-4 py-3">

                                    <input type="radio" name="marital_status" value="Menikah" x-model="maritalStatus"
                                        @checked(old('marital_status', $submission->marital_status) == 'Menikah')>

                                    Menikah

                                </label>

                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-4 py-3">

                                    <input type="radio" name="marital_status" value="Duda/Janda" x-model="maritalStatus"
                                        @checked(old('marital_status', $submission->marital_status) == 'Duda/Janda')>

                                    Duda / Janda

                                </label>

                            </div>

                        </div>

                        <div x-show="maritalStatus=='Menikah'" x-transition>

                            <label class="mb-2 block text-sm font-semibold">

                                Nama Pasangan

                            </label>

                            <input type="text" name="nm_pasangan" value="{{ old('nm_pasangan', $submission->nm_pasangan) }}"
                                class="form-input">

                        </div>

                        <div x-show="maritalStatus=='Menikah'" x-transition>

                            <label class="mb-2 block text-sm font-semibold">

                                Tanggal Pernikahan

                            </label>

                            <input type="date" name="tgl_nikah"
                                value="{{ old('tgl_nikah', optional($submission->tgl_nikah)->format('Y-m-d')) }}"
                                max="{{ $today }}" class="form-input">

                            <p class="field-help">
                                Kosongkan bila Anda tidak mengingat tanggal pernikahan.
                            </p>
                        </div>

                        <div x-show="maritalStatus=='Menikah'" x-transition>

                            <label class="mb-2 block text-sm font-semibold">

                                Nomor Kartu Keluarga

                            </label>

                            <input type="text" name="no_kk" value="{{ old('no_kk', $submission->no_kk) }}" class="form-input">

                        </div>

                    </div>

                </section>

                <hr class="border-slate-200">

                <section aria-labelledby="children-heading">

                    <div class="mb-5">

                        <p class="text-xs font-bold uppercase tracking-wider text-brand-600">
                            Bagian 4
                        </p>

                        <h2 id="children-heading" class="text-xl font-bold">

                            Data Anak

                        </h2>

                        <p class="mt-1 text-sm text-slate-600">
                            Tuliskan nama anak sesuai data keluarga.
                        </p>

                    </div>

                    <div>

                        <label class="mb-2 block text-sm font-semibold">

                            Apakah memiliki anak?

                        </label>

                        <div class="flex flex-wrap gap-3">

                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-4 py-3">

                                <input type="radio" name="has_children" value="1" x-model="hasChildren"
                                    @checked(old('has_children', $submission->has_children ? '1' : '0') == '1')>
                                Ya

                            </label>

                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-4 py-3">

                                <input type="radio" name="has_children" value="0" x-model="hasChildren"
                                    @checked(old('has_children', $submission->has_children ? '1' : '0') == '0')>
                                Tidak

                            </label>

                        </div>

                    </div>

                    <div class="mt-5 space-y-3" x-show="hasChildren=='1'" x-transition>

                        <template x-for="(child,index) in children" :key="index">

                            <div class="flex gap-3">

                                <input type="text" class="form-input flex-1" :name="'children[' + index + ']'" x-model="children[index]"
                                    placeholder="Nama Anak">

                                <button type="button" @click="removeChild(index)" class="rounded-xl bg-red-600 px-4 text-white">

                                    Hapus

                                </button>

                            </div>

                        </template>

                        <button type="button" @click="if(children.length < 6) addChild()"
                            class="rounded-xl border border-slate-800 px-5 py-2 font-semibold">

                            + Tambah Nama Anak

                        </button>
                        <p class="mt-2 text-xs text-slate-500">
                            Maksimal 6 nama anak.
                        </p>

                        {{-- Error validasi --}}
                        @error('children')
                            <p class="mt-2 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                </section>

                <hr class="border-slate-200">

                <section aria-labelledby="notes-heading">
                    <div class="mb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-600">Bagian 5</p>
                        <h2 id="notes-heading" class="text-xl font-bold">Konfirmasi
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Mohon periksa kembali seluruh data yang telah diisi sebelum mengirimkan formulir.
                        </p>
                    </div>

                    <div>
                        <label for="notes" class="mb-2 block text-sm font-semibold">Catatan tambahan</label>
                        <textarea id="notes" name="notes" rows="4" maxlength="1000" class="form-input"
                            placeholder="Misalnya: nomor sebelumnya sudah tidak aktif, ada koreksi nama, atau informasi lain yang perlu diketahui admin.">{{ old('notes', $submission->notes) }}</textarea>
                        @error('notes')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="mt-5 flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm leading-6">
                        <input type="checkbox" name="privacy_consent" value="1" @checked(old('privacy_consent', $submission->privacy_consent)) required
                            class="mt-1 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                        <span>
                            Saya menyatakan bahwa data yang saya isi adalah benar dan menyetujui penggunaannya untuk administrasi serta
                            pelayanan internal gereja.
                            <span class="font-semibold text-red-600">*</span>
                        </span>
                    </label>
                    @error('privacy_consent')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </section>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs leading-5 text-slate-500">Data akan masuk sebagai pengajuan dan belum langsung mengubah data jemaat
                        utama.</p>
                    <button type="submit"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl bg-brand-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-4 focus:ring-brand-200">
                        Simpan Perubahan Data
                    </button>
                </div>
            </form>
        </section>
    </main>

    <style>
        [x-cloak] {
            display: none !important;
        }

        .form-input {
            width: 100%;
            border-radius: 0.75rem;
            border: 1px solid rgb(203 213 225);
            background: #fff;
            padding: 0.75rem 0.875rem;
            font-size: 0.875rem;
            line-height: 1.25rem;
            color: rgb(15 23 42);
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .form-input:focus {
            border-color: #3895f3;
            box-shadow: 0 0 0 4px rgb(56 149 243 / 0.15);
        }

        .field-help {
            margin-top: .35rem;
            font-size: .75rem;
            line-height: 1rem;
            color: rgb(100 116 139);
        }

        .field-error {
            margin-top: .35rem;
            font-size: .75rem;
            line-height: 1rem;
            color: rgb(185 28 28);
        }
    </style>

    <script>
        function memberUpdateForm(initialData = {}) {

            return {

                maritalStatus: initialData.maritalStatus ??
                    @json(old('marital_status', $submission->marital_status ?? 'Single')),

                hasChildren: String(
                    initialData.hasChildren ??
                    @json(old('has_children', $submission->has_children ? '1' : '0'))
                ),

                statusBaptisan: initialData.statusBaptisan ??
                    @json(old('status_baptisan', $submission->status_baptisan ?? 'Belum')),

                children: initialData.children ??
                    @json(old('children', $submission->children ?? [])),

                addChild() {

                    if (this.children.length >= 6) {
                        return;
                    }

                    this.children.push('');

                },

                removeChild(index) {

                    this.children.splice(index, 1);

                }

            };

        }
    </script>
</body>

</html>
