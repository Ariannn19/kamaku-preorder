<!DOCTYPE html>
<html lang="id" class="bg-kanvas">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') | KamaKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500..700&family=Plus+Jakarta+Sans:wght@400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
    <style>
        :focus-visible {
            outline: 2px solid #1B365D;
            outline-offset: 2px;
        }

        summary,
        select,
        label[for] {
            cursor: pointer;
        }

        button:disabled {
            cursor: not-allowed;
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            ::before,
            ::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-kanvas font-sans text-tinta antialiased">
    @php
    $navBase = 'flex min-h-11 items-center gap-3 px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white';
    $navAktif = 'bg-white font-semibold text-[#102442]';
    $navBiasa = 'text-slate-200 hover:bg-white/10 hover:text-white';
    @endphp

    <a href="#konten-admin" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-shibori focus:px-4 focus:py-3 focus:text-white">Lewati ke konten</a>

    <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-[#0F172A]/60 lg:hidden"></div>

    <div class="min-h-screen lg:flex">
        <aside id="admin-sidebar" class="invisible fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col justify-between bg-[#102442] text-white transition-transform duration-200 motion-reduce:transition-none lg:visible lg:sticky lg:top-0 lg:h-screen lg:w-60 lg:translate-x-0">
            <div class="flex min-h-0 flex-1 flex-col">
                <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/15 px-6">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-7 w-7 items-center justify-center border border-white/50 font-serif text-sm font-semibold">K</div>
                        <span class="font-serif text-xl font-semibold">KamaKu</span>
                    </div>
                    <button type="button" id="sidebar-close" class="flex min-h-11 min-w-11 items-center justify-center text-white hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white lg:hidden">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path d="M3 3l12 12M15 3L3 15" />
                        </svg>
                        <span class="sr-only">Tutup menu navigasi</span>
                    </button>
                </div>

                <nav aria-label="Navigasi admin" class="flex-1 space-y-1 overflow-y-auto p-3">
                    <a href="{{ route('admin.dashboard') }}"
                        @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
                        class="{{ $navBase }} {{ request()->routeIs('admin.dashboard') ? $navAktif : $navBiasa }}">
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('admin.categories.index') }}"
                        @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif
                        class="{{ $navBase }} {{ request()->routeIs('admin.categories.*') ? $navAktif : $navBiasa }}">
                        <span>Kategori</span>
                    </a>
                    <a href="{{ route('admin.events.index') }}"
                        @if (request()->routeIs('admin.events.*')) aria-current="page" @endif
                        class="{{ $navBase }} {{ request()->routeIs('admin.events.*') ? $navAktif : $navBiasa }}">
                        <span>Event</span>
                    </a>
                    @if(Route::has('admin.products.index'))
                    <a href="{{ route('admin.products.index') }}"
                        @if (request()->routeIs('admin.products.*')) aria-current="page" @endif
                        class="{{ $navBase }} {{ request()->routeIs('admin.products.*') ? $navAktif : $navBiasa }}">
                        <span>Produk</span>
                    </a>
                    @endif
                    @if(Route::has('admin.orders.index'))
                    <a href="{{ route('admin.orders.index') }}"
                        @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif
                        class="{{ $navBase }} {{ request()->routeIs('admin.orders.*') ? $navAktif : $navBiasa }}">
                        <span>Pesanan</span>
                    </a>
                    @endif
                    @if(Route::has('admin.reports.index'))
                    <a href="{{ route('admin.reports.index') }}"
                        @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif
                        class="{{ $navBase }} {{ request()->routeIs('admin.reports.*') ? $navAktif : $navBiasa }}">
                        <span>Laporan</span>
                    </a>
                    @endif
                </nav>
            </div>

            <div class="shrink-0 border-t border-white/15 p-3">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-11 w-full items-center justify-center gap-2 border border-red-400/60 bg-red-500/15 px-3 text-sm font-semibold text-red-200 hover:bg-red-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path d="M6 2H3v12h3M10 5l3 3-3 3M13 8H6" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-garis bg-white px-4 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" id="sidebar-open" aria-controls="admin-sidebar" aria-expanded="false" class="flex min-h-11 min-w-11 items-center justify-center border border-garis bg-white text-tinta hover:bg-shibori-muda lg:hidden">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M2 5h14M2 9h14M2 13h14" />
                        </svg>
                        <span class="sr-only">Buka menu navigasi</span>
                    </button>
                    <div class="truncate font-serif text-lg font-semibold text-tinta">@yield('title', 'Admin Panel')</div>
                </div>
                <div class="flex shrink-0 items-center gap-2 text-sm">
                    <span class="max-w-[8rem] truncate font-medium text-tinta sm:max-w-xs">{{ auth()->user()->name ?? 'Admin' }}</span>
                    <span class="border border-garis bg-shibori-muda px-2.5 py-0.5 text-xs font-semibold capitalize text-shibori">
                        {{ auth()->user()->role ?? 'admin' }}
                    </span>
                </div>
            </header>

            <main id="konten-admin" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
    <script>
        (function() {
            var sidebar = document.getElementById('admin-sidebar');
            var overlay = document.getElementById('sidebar-overlay');
            var buka = document.getElementById('sidebar-open');
            var tutup = document.getElementById('sidebar-close');
            var terbuka = false;

            function atur(nilai, pindahFokus) {
                terbuka = nilai;
                sidebar.classList.toggle('-translate-x-full', !nilai);
                sidebar.classList.toggle('invisible', !nilai);
                overlay.classList.toggle('hidden', !nilai);
                document.body.classList.toggle('overflow-hidden', nilai);
                buka.setAttribute('aria-expanded', nilai ? 'true' : 'false');
                if (pindahFokus) {
                    (nilai ? tutup : buka).focus();
                }
            }

            buka.addEventListener('click', function() {
                atur(true, true);
            });
            tutup.addEventListener('click', function() {
                atur(false, true);
            });
            overlay.addEventListener('click', function() {
                atur(false, true);
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && terbuka) {
                    atur(false, true);
                }
            });
            window.addEventListener('resize', function() {
                if (terbuka && window.innerWidth >= 1024) {
                    atur(false, false);
                }
            });
        })();
    </script>
</body>

</html>
