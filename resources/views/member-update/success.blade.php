<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Data Berhasil Dikirim</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css'])
</head>

<body class="siger-public min-h-screen bg-[#f5f7fb] text-slate-900 antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-xl items-center px-4 py-8 sm:px-6">
        <section class="w-full rounded-3xl bg-white p-7 text-center shadow-xl ring-1 ring-slate-200/80 sm:p-10">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-700">✓</div>
            <p class="mt-6 text-sm font-semibold uppercase tracking-[0.18em] text-brand-600">Pengajuan diterima</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Terima kasih.</h1>
            <p class="mt-4 text-sm leading-6 text-slate-600 sm:text-base">
                Data Anda telah kami terima dan akan diverifikasi oleh admin gereja sebelum diperbarui pada sistem data jemaat.
            </p>

            <div class="mt-7 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kode pengajuan</p>
                <p class="mt-1 font-mono text-lg font-bold tracking-wide text-slate-900">{{ $submissionCode }}</p>
                <p class="mt-2 text-xs leading-5 text-slate-500">Simpan kode ini apabila Anda perlu menghubungi admin gereja terkait
                    pengajuan ini.</p>
            </div>
        </section>
    </main>
</body>

</html>
