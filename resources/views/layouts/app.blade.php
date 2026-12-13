<!DOCTYPE html>
<html lang="id" class="bg-kanvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'KamaKu')</title>
    <meta name="description" content="@yield('description', 'Katalog batik pre-order KamaKu.')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500..700&family=Plus+Jakarta+Sans:wght@400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-kanvas font-sans text-tinta antialiased">
    @php
        $navLinks = [
            ['label' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home')],
            ['label' => 'Produk', 'href' => route('products.index'), 'active' => request()->routeIs('products.*')],
        ];
    @endphp
    @auth
        @php
            $navLinks[] = ['label' => 'Pesanan Saya', 'href' => route('customer.orders.index'), 'active' => request()->routeIs('customer.orders.*')];
        @endphp
    @endauth

    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-shibori focus:px-4 focus:py-3 focus:text-white">Lewati ke konten</a>

    <header class="border-b border-garis bg-white">
        <div class="relative mx-auto flex h-16 w-full max-w-6xl items-stretch justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center font-serif text-2xl font-semibold text-tinta">KamaKu</a>

            <div class="hidden items-stretch gap-6 md:flex">
                <nav aria-label="Navigasi utama" class="flex items-stretch gap-1">
                    @foreach ($navLinks as $link)
                        <a href="{{ $link['href'] }}"
                           @if ($link['active']) aria-current="page" @endif
                           class="flex items-center border-b-2 px-3 text-sm font-medium {{ $link['active'] ? 'border-shibori text-tinta' : 'border-transparent text-badan hover:border-garis hover:text-tinta' }}">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-3">
                    @auth
                        <span class="max-w-40 truncate text-sm text-badan">{{ auth()->user()->name }}</span>
                        <a href="{{ route('customer.cart.index') }}" class="flex min-h-11 items-center border border-shibori px-4 text-sm font-medium text-shibori hover:bg-shibori-muda">Keranjang</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex min-h-11 items-center gap-2 border border-red-700 bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800 active:bg-red-900">
                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M6 2H3v12h3M10 5l3 3-3 3M13 8H6"/></svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    @else
                        <div class="flex items-center border border-shibori text-sm font-medium">
                            <a href="{{ route('login') }}" class="flex min-h-11 items-center px-4 text-shibori hover:bg-shibori-muda">Login</a>
                            <span aria-hidden="true" class="text-badan">/</span>
                            <a href="{{ route('register') }}" class="flex min-h-11 items-center px-4 text-shibori hover:bg-shibori-muda">Register</a>
                        </div>
                    @endauth
                </div>
            </div>

            <details data-menu class="flex items-center md:hidden">
                <summary class="flex min-h-11 list-none items-center gap-2 border border-garis px-3 text-sm font-medium text-tinta hover:bg-shibori-muda [&::-webkit-details-marker]:hidden">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 5h14M2 9h14M2 13h14"/></svg>
                    <span>Menu</span>
                </summary>
                <div class="absolute left-0 right-0 top-full z-40 border-y border-garis bg-white px-4 py-2 sm:px-6">
                    <nav aria-label="Navigasi seluler" class="flex flex-col">
                        @foreach ($navLinks as $link)
                            <a href="{{ $link['href'] }}"
                               @if ($link['active']) aria-current="page" @endif
                               class="flex min-h-11 items-center border-b border-garis text-sm font-medium {{ $link['active'] ? 'text-shibori' : 'text-tinta' }}">
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                        @auth
                            <a href="{{ route('customer.cart.index') }}" class="flex min-h-11 items-center border-b border-garis text-sm font-medium text-tinta">Keranjang</a>
                            <form method="POST" action="{{ route('logout') }}" class="py-3">
                                @csrf
                                <button type="submit" class="flex min-h-11 w-full items-center justify-center gap-2 border border-red-700 bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800 active:bg-red-900">
                                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M6 2H3v12h3M10 5l3 3-3 3M13 8H6"/></svg>
                                    <span>Keluar ({{ auth()->user()->name }})</span>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="flex min-h-11 items-center border-b border-garis text-sm font-medium text-tinta">Login</a>
                            <a href="{{ route('register') }}" class="flex min-h-11 items-center text-sm font-medium text-tinta">Register</a>
                        @endauth
                    </nav>
                </div>
            </details>
        </div>
    </header>

    <main id="konten" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
        @yield('content')
    </main>

    @php
        $whatsapp = config('kamaku.whatsapp');
        $instagram = config('kamaku.instagram');
        $email = config('kamaku.email');
    @endphp

    <footer class="mt-16 border-t border-garis bg-white">
        <div class="mx-auto grid w-full max-w-6xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-[1.2fr_1fr_1fr] lg:px-8">
            <section aria-labelledby="footer-kontak">
                <h2 id="footer-kontak" class="font-serif text-lg font-semibold text-tinta">Kontak KamaKu</h2>
                <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>
                @if ($whatsapp || $instagram || $email)
                    <ul class="mt-4 space-y-3 text-sm">
                        @if ($whatsapp)
                            <li>
                                <span class="block text-badan">WhatsApp</span>
                                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $whatsapp) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-tinta underline underline-offset-4 hover:text-shibori">{{ $whatsapp }}</a>
                            </li>
                        @endif
                        @if ($instagram)
                            <li>
                                <span class="block text-badan">Instagram</span>
                                <a href="https://instagram.com/{{ ltrim($instagram, '@') }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-tinta underline underline-offset-4 hover:text-shibori">{{ '@'.ltrim($instagram, '@') }}</a>
                            </li>
                        @endif
                        @if ($email)
                            <li>
                                <span class="block text-badan">Email</span>
                                <a href="mailto:{{ $email }}" class="inline-flex min-h-11 items-center break-all text-tinta underline underline-offset-4 hover:text-shibori">{{ $email }}</a>
                            </li>
                        @endif
                    </ul>
                @else
                    <p class="mt-4 text-sm text-badan">Kontak belum tersedia.</p>
                @endif
            </section>

            <section aria-labelledby="footer-lokasi">
                <h2 id="footer-lokasi" class="font-serif text-lg font-semibold text-tinta">Lokasi Workshop</h2>
                <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>
                <address class="mt-4 text-sm not-italic leading-relaxed text-badan">Jl. Riau No. 114, Bandung</address>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode('Jl. Riau No. 114, Bandung') }}" target="_blank" rel="noopener" class="mt-2 inline-flex min-h-11 items-center text-sm text-tinta underline underline-offset-4 hover:text-shibori">Buka di Google Maps</a>
            </section>

            <section aria-labelledby="footer-jadwal">
                <h2 id="footer-jadwal" class="font-serif text-lg font-semibold text-tinta">Info Jadwal PO</h2>
                <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>
                <p class="mt-4 text-sm leading-relaxed text-badan">Tanggal buka dan tutup PO tertera pada setiap produk. Produk event mengikuti jadwal event.</p>
                <a href="{{ route('products.index') }}" class="mt-2 inline-flex min-h-11 items-center text-sm text-tinta underline underline-offset-4 hover:text-shibori">Lihat jadwal di katalog</a>
            </section>
        </div>
        <div class="border-t border-garis">
            <p class="mx-auto w-full max-w-6xl px-4 py-4 text-sm text-badan sm:px-6 lg:px-8">&copy; {{ date('Y') }} KamaKu</p>
        </div>
    </footer>

    @stack('scripts')
    <script>
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') { return; }
            document.querySelectorAll('details[data-menu][open]').forEach(function (d) {
                d.removeAttribute('open');
                var s = d.querySelector('summary');
                if (s) { s.focus(); }
            });
        });
        document.addEventListener('click', function (e) {
            document.querySelectorAll('details[data-menu][open]').forEach(function (d) {
                if (!d.contains(e.target)) { d.removeAttribute('open'); }
            });
        });
    </script>
</body>
</html>
