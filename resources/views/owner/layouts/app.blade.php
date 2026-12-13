<!DOCTYPE html>
<html lang="id" class="bg-kanvas">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Owner') | KamaKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500..700&family=Plus+Jakarta+Sans:wght@400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-kanvas font-sans text-tinta antialiased">
    @php
        $ownerNav = [
            [
                'label' => 'Dashboard Ringkasan',
                'href' => route('owner.dashboard'),
                'active' => request()->routeIs('owner.dashboard'),
            ],
            [
                'label' => 'Laporan Bisnis & Produksi',
                'href' => route('owner.reports'),
                'active' => request()->routeIs('owner.reports*') || request()->routeIs('owner.orders.*'),
            ],
        ];
    @endphp

    <a href="#owner-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-shibori focus:px-4 focus:py-3 focus:text-sm focus:font-medium focus:text-white">
        Lewati ke konten utama
    </a>

    <div class="flex min-h-screen">
        {{-- Backdrop Mobile --}}
        <div id="owner-backdrop" class="fixed inset-0 z-30 hidden bg-slate-950/60 lg:hidden" aria-hidden="true"></div>

        {{-- Sidebar Kiri (Desktop Sticky & Mobile Drawer) --}}
        <aside id="owner-sidebar"
               aria-label="Navigasi Portal Owner"
               class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col justify-between border-r border-slate-800 bg-shibori-tua text-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:shrink-0">
            <div>
                <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
                    <a href="{{ route('owner.dashboard') }}" class="flex items-center gap-3 focus-visible:outline-white">
                        <span class="flex h-8 w-8 items-center justify-center border border-white/30 bg-shibori font-serif text-base font-semibold text-white">K</span>
                        <span>
                            <span class="block font-serif text-lg font-semibold leading-none tracking-tight text-white">KamaKu</span>
                            <span class="mt-1 block text-[11px] uppercase tracking-wider text-slate-300">Portal Owner</span>
                        </span>
                    </a>

                    <button type="button"
                            id="owner-sidebar-close"
                            aria-label="Tutup menu navigasi"
                            class="flex h-10 w-10 items-center justify-center border border-white/20 text-slate-200 hover:bg-white/10 hover:text-white focus-visible:outline-white lg:hidden">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 4l10 10M14 4L4 14"/></svg>
                    </button>
                </div>

                <div class="border-b border-white/10 px-5 py-3">
                    <span class="inline-flex items-center border border-sky-300/30 bg-sky-400/10 px-2.5 py-1 text-[11px] font-medium tracking-wide text-sky-200">
                        Mode Pantau (Read-Only)
                    </span>
                </div>

                <nav class="space-y-1.5 p-3 text-sm">
                    @foreach ($ownerNav as $item)
                        <a href="{{ $item['href'] }}"
                           @if ($item['active']) aria-current="page" @endif
                           class="flex min-h-11 items-center border px-3.5 py-2.5 font-medium transition-colors focus-visible:outline-white {{ $item['active'] ? 'border-white bg-white text-shibori-tua font-semibold' : 'border-transparent text-slate-200 hover:border-white/15 hover:bg-white/10 hover:text-white' }}">
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="border-t border-white/10 p-3">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex min-h-11 w-full items-center justify-center gap-2 border border-red-400/60 bg-red-500/15 px-4 py-2.5 text-sm font-semibold text-red-200 transition-colors hover:bg-red-600 hover:text-white focus-visible:outline-white">
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M6 2H3v12h3M10 5l3 3-3 3M13 8H6"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Konten Utama --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-garis bg-white px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button type="button"
                            id="owner-sidebar-open"
                            aria-controls="owner-sidebar"
                            aria-expanded="false"
                            aria-label="Buka menu navigasi"
                            class="flex h-11 w-11 items-center justify-center border border-garis bg-white text-tinta hover:bg-shibori-muda lg:hidden">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M2 5h14M2 9h14M2 13h14"/></svg>
                    </button>
                    <div>
                        <p class="text-xs text-badan">Portal Eksekutif KamaKu</p>
                        <p class="text-sm font-semibold text-tinta">@yield('title', 'Portal Owner')</p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 text-sm">
                    <span class="hidden text-badan sm:inline">Login sebagai:</span>
                    <span class="max-w-36 truncate font-medium text-tinta sm:max-w-none">{{ auth()->user()->name ?? 'Owner' }}</span>
                    <span class="border border-shibori bg-shibori-muda px-2.5 py-0.5 text-xs font-semibold text-shibori">
                        Owner
                    </span>
                </div>
            </header>

            <main id="owner-content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @yield('content')
            </main>

            <footer class="border-t border-garis bg-white px-4 py-4 text-xs text-badan sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
                    <span>&copy; {{ date('Y') }} KamaKu Pre-Order System</span>
                    <span>Portal Owner &middot; Mode Pantau</span>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('owner-sidebar');
            const backdrop = document.getElementById('owner-backdrop');
            const openBtn = document.getElementById('owner-sidebar-open');
            const closeBtn = document.getElementById('owner-sidebar-close');

            if (!sidebar || !backdrop || !openBtn) return;

            const openDrawer = () => {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                openBtn.setAttribute('aria-expanded', 'true');
                closeBtn?.focus();
            };

            const closeDrawer = () => {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                openBtn.setAttribute('aria-expanded', 'false');
            };

            openBtn.addEventListener('click', openDrawer);
            closeBtn?.addEventListener('click', closeDrawer);
            backdrop.addEventListener('click', closeDrawer);

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !backdrop.classList.contains('hidden')) {
                    closeDrawer();
                    openBtn.focus();
                }
            });
        });
    </script>
</body>
</html>