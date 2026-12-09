<!doctype html>
<html lang="id" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a1022">
    <title>Masuk · SIGER KAIROS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="siger-public h-full bg-white text-slate-800 antialiased">
    <x-toast />

    <main class="grid min-h-full lg:grid-cols-[1.05fr_1fr]">
        {{-- Panel identitas --}}
        <section class="relative hidden overflow-hidden bg-ink-950 lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16"
            aria-hidden="true">
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute -left-32 -top-32 size-[28rem] rounded-full bg-brand-600/25 blur-3xl"></div>
                <div class="absolute -bottom-40 right-0 size-[30rem] rounded-full bg-cyan-500/10 blur-3xl"></div>
                <svg class="absolute inset-0 size-full opacity-[0.07]" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern id="grid" width="32" height="32" patternUnits="userSpaceOnUse">
                            <path d="M32 0H0v32" fill="none" stroke="white" stroke-width="1" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#grid)" />
                </svg>
            </div>

            <div class="relative flex items-center gap-3">
                <span class="flex size-12 items-center justify-center rounded-xl bg-white p-1.5 shadow-lg">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="size-full object-contain">
                </span>
                <span>
                    <span class="block text-base font-bold tracking-tight text-white">SIGER KAIROS</span>
                    <span class="block text-xs text-slate-400">GSJA Kairos Manado</span>
                </span>
            </div>

            <div class="relative max-w-md">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-300">Sistem Informasi Gereja</p>
                <h2 class="mt-4 text-4xl font-bold leading-[1.15] tracking-tight text-white xl:text-[2.75rem]">Melayani dengan tertib,
                    bertumbuh bersama.</h2>
                <p class="mt-5 text-[15px] leading-7 text-slate-400">Kelola data jemaat, kehadiran ibadah, kegiatan, kunjungan, dan dokumen
                    gerejawi dalam satu tempat.</p>

                <dl class="mt-10 grid grid-cols-3 gap-4 border-t border-white/10 pt-8">
                    <div>
                        <dt class="text-xs text-slate-500">Jemaat</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-200">Data terpusat</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Kehadiran</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-200">Tercatat rapi</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Pelayanan</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-200">Tindak lanjut</dd>
                    </div>
                </dl>
            </div>

            <p class="relative text-xs text-slate-500">&copy; {{ date('Y') }} SIGER KAIROS · Manado</p>
        </section>

        {{-- Formulir masuk --}}
        <section class="flex items-center justify-center px-5 py-12 sm:px-10" aria-labelledby="login-heading">
            <div class="w-full max-w-[400px]">
                <div class="mb-10 flex items-center gap-3 lg:hidden">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo GSJA Kairos Manado" class="size-full object-contain">
                    </span>
                    <span>
                        <span class="block text-base font-bold tracking-tight text-slate-900">SIGER KAIROS</span>
                        <span class="block text-xs text-slate-500">GSJA Kairos Manado</span>
                    </span>
                </div>

                <h1 id="login-heading" class="text-[1.75rem] font-bold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
                <p class="mt-2 text-sm leading-6 text-slate-500">Gunakan email dan kata sandi yang terdaftar untuk melanjutkan.</p>

                @if ($errors->any())
                    <div class="alert-error mt-6 flex items-start gap-2.5" role="alert">
                        <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ url('/login') }}" class="mt-8 space-y-5" x-data="{ show: false, loading: false }"
                    x-on:submit="loading = true">
                    @csrf
                    <div>
                        <label for="email" class="form-label">Email</label>
                        <div class="relative">
                            <x-icon name="mail"
                                class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                                autocomplete="email" placeholder="nama@email.com" class="form-control py-3 pl-10">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="form-label">Kata sandi</label>
                        <div class="relative">
                            <x-icon name="shield"
                                class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                            <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required
                                autocomplete="current-password" placeholder="••••••••" class="form-control py-3 pl-10 pr-11">
                            <button type="button" x-on:click="show = !show"
                                class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                                :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" aria-label="Tampilkan kata sandi">
                                <x-icon name="eye" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-slate-600">
                        <input name="remember" type="checkbox" value="1" class="size-4 rounded border-slate-300">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="btn-primary w-full py-3" x-bind:disabled="loading">
                        <span x-show="!loading">Masuk</span>
                        <span x-cloak x-show="loading" class="inline-flex items-center gap-2"><span
                                class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>Memproses…</span>
                    </button>
                </form>

                <p class="mt-10 text-center text-xs text-slate-400">Butuh akses? Hubungi administrator gereja.</p>
            </div>
        </section>
    </main>

    @livewireScripts
</body>

</html>
