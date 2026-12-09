@props(['title' => 'SIGER KAIROS'])

<!doctype html>
<html lang="id" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a1022">
    <title>{{ $title }} · SIGER KAIROS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="siger-admin min-h-full bg-[#f5f7fb] text-slate-800 antialiased" x-data="{ sidebarOpen: false }"
    x-on:keydown.escape.window="sidebarOpen = false">
    <a href="#konten-utama"
        class="sr-only z-[60] rounded-lg bg-white px-4 py-2 text-sm font-semibold text-brand-700 shadow focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
        Lewati ke konten</a>

    <div class="min-h-screen lg:flex">
        @auth
            {{-- Sidebar desktop --}}
            <aside class="hidden w-[272px] shrink-0 lg:block">
                <div class="fixed inset-y-0 left-0 flex w-[272px] flex-col bg-ink-950 text-white">
                    <x-admin-brand />
                    <div class="scrollbar-thin flex-1 overflow-y-auto px-4 pb-6 pt-2"><x-admin-navigation /></div>
                    <x-admin-user-footer />
                </div>
            </aside>

            {{-- Sidebar mobile --}}
            <div x-cloak x-show="sidebarOpen" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu navigasi">
                <div x-show="sidebarOpen" x-transition.opacity class="absolute inset-0 bg-ink-950/60 backdrop-blur-sm"
                    x-on:click="sidebarOpen = false"></div>
                <div x-show="sidebarOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full"
                    x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
                    class="relative flex h-full w-[min(85vw,300px)] flex-col bg-ink-950 text-white shadow-pop">
                    <button type="button" x-on:click="sidebarOpen = false"
                        class="absolute right-3 top-5 rounded-lg p-2 text-slate-400 hover:bg-white/10 hover:text-white" aria-label="Tutup menu">
                        <x-icon name="close" class="size-5" />
                    </button>
                    <x-admin-brand />
                    <div class="scrollbar-thin flex-1 overflow-y-auto px-4 pb-6 pt-2"><x-admin-navigation /></div>
                    <x-admin-user-footer />
                </div>
            </div>
        @endauth

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 backdrop-blur-md">
                <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        @auth
                            <button type="button" x-on:click="sidebarOpen = true" class="btn-icon -ml-1 border border-slate-200 lg:hidden"
                                aria-label="Buka menu">
                                <x-icon name="menu" class="size-5" />
                            </button>
                        @endauth
                        <nav class="flex min-w-0 items-center gap-1.5 text-sm" aria-label="Lokasi halaman">
                            <a href="{{ url('/admin') }}"
                                class="hidden shrink-0 items-center gap-1.5 font-medium text-slate-500 transition hover:text-brand-700 sm:inline-flex">
                                <x-icon name="home" class="size-4" />
                                <span>Beranda</span>
                            </a>
                            <x-icon name="chevron-right" class="hidden size-3.5 shrink-0 text-slate-300 sm:block" />
                            <span class="truncate font-semibold text-slate-900">{{ $title }}</span>
                        </nav>
                    </div>

                    @auth
                        <div class="flex shrink-0 items-center gap-2">
                            <span
                                class="hidden items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 md:inline-flex">
                                <x-icon name="calendar" class="size-3.5 text-slate-400" />
                                {{ now()->locale('id')->translatedFormat('l, d F Y') }}
                            </span>
                            @if (Route::has('assistant.index'))
                                <a href="{{ route('assistant.index') }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 ring-1 ring-inset ring-brand-100 transition hover:bg-brand-100"
                                    title="Asisten Gereja">
                                    <x-icon name="sparkles" class="size-3.5" />
                                    <span class="hidden sm:inline">Tanya Asisten</span>
                                </a>
                            @endif
                        </div>
                    @endauth
                </div>
            </header>

            <x-toast />

            <main id="konten-utama" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                {{ $slot }}
            </main>

            <footer class="border-t border-slate-200/70 px-4 py-4 text-center text-xs text-slate-400 sm:px-6 lg:px-8">
                &copy; {{ date('Y') }} SIGER KAIROS · GSJA Kairos Manado
            </footer>
        </div>
    </div>

    @livewireScripts
</body>

</html>
