@extends('layouts.app')

@php
    $tipeAktif = $tipeAktif ?? '';
    $judulHalaman = match (true) {
        (bool) $selectedEvent => $selectedEvent->nama_event,
        $tipeAktif === 'event' => 'Katalog Event',
        $tipeAktif === 'general' => 'Katalog General',
        default => 'Etalase Katalog',
    };
@endphp

@section('title', $judulHalaman.' | KamaKu')
@section('description', 'Etalase katalog KamaKu. Pisahkan koleksi Pre-Order Event dan Produk General, lalu saring sesuai kategori.')

@section('content')
    @php
        $banner = file_exists(public_path('images/banner-kamaku.jpg')) ? asset('images/banner-kamaku.jpg') : null;
        $urutan = [
            'terbaru' => 'Terbaru',
            'harga_terendah' => 'Harga Terendah',
            'harga_tertinggi' => 'Harga Tertinggi',
        ];
        $urutanAktif = request('urutkan', 'terbaru');
        $filterAktif = request()->filled('kategori') || $selectedEvent || $tipeAktif !== '' || $urutanAktif !== 'terbaru';
        $kelasField = 'h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta';
        $baseQuery = array_filter([
            'kategori' => request('kategori'),
            'urutkan' => $urutanAktif !== 'terbaru' ? $urutanAktif : null,
        ]);
    @endphp

    <x-hero-banner :event="$selectedEvent" :image="$banner" />

    <section aria-labelledby="etalase-title" class="mt-12">
        <h2 id="etalase-title" class="font-serif text-2xl font-semibold text-tinta">
            @if ($selectedEvent)
                Produk {{ $selectedEvent->nama_event }}
            @elseif ($tipeAktif === 'event')
                Katalog Pre-Order Event
            @elseif ($tipeAktif === 'general')
                Katalog Produk General
            @else
                Etalase Katalog KamaKu
            @endif
        </h2>
        <span aria-hidden="true" class="mt-3 block h-0.5 w-12 bg-shibori"></span>

        {{-- Tab Pemisah Katalog Event vs General --}}
        <nav aria-label="Tipe katalog" class="mt-6 flex flex-wrap gap-2">
            <a href="{{ route('products.index', $baseQuery) }}"
               @if ($tipeAktif === '' && ! $selectedEvent) aria-current="page" @endif
               class="inline-flex min-h-11 items-center border px-4 text-sm font-medium {{ $tipeAktif === '' && ! $selectedEvent ? 'border-shibori bg-shibori text-white' : 'border-garis bg-white text-tinta hover:bg-shibori-muda' }}">
                Semua Katalog
            </a>
            <a href="{{ route('products.index', array_merge($baseQuery, ['tipe' => 'event'])) }}"
               @if ($tipeAktif === 'event') aria-current="page" @endif
               class="inline-flex min-h-11 items-center border px-4 text-sm font-medium {{ $tipeAktif === 'event' ? 'border-shibori bg-shibori text-white' : 'border-garis bg-white text-tinta hover:bg-shibori-muda' }}">
                Katalog Event
            </a>
            <a href="{{ route('products.index', array_merge($baseQuery, ['tipe' => 'general'])) }}"
               @if ($tipeAktif === 'general') aria-current="page" @endif
               class="inline-flex min-h-11 items-center border px-4 text-sm font-medium {{ $tipeAktif === 'general' ? 'border-shibori bg-shibori text-white' : 'border-garis bg-white text-tinta hover:bg-shibori-muda' }}">
                Katalog General
            </a>
        </nav>

        @if ($errors->any())
            <div role="alert" class="mt-6 border border-garis bg-white p-4 text-sm text-tinta">
                <p class="font-medium">Filter tidak bisa diterapkan.</p>
                <ul class="mt-1 list-disc pl-5 text-badan">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('products.index') }}" class="mt-2 inline-flex min-h-11 items-center underline underline-offset-4 hover:text-shibori">Kembali ke katalog tanpa filter</a>
            </div>
        @endif

        <form id="filter-form" method="GET" action="{{ route('products.index') }}" class="mt-4 grid gap-4 border border-garis bg-white p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
            <input type="hidden" id="tipe" name="tipe" value="{{ $tipeAktif === 'event' && ! $selectedEvent ? 'event' : '' }}">

            <div>
                <label for="kategori" class="mb-1 block text-sm font-medium text-tinta">Kategori</label>
                <select id="kategori" name="kategori" class="{{ $kelasField }}">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(request('kategori') === $category->slug)>{{ $category->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="event" class="mb-1 block text-sm font-medium text-tinta">Event / Tipe</label>
                <select id="event" name="event" class="{{ $kelasField }}">
                    <option value="">Semua Event &amp; General</option>
                    <option value="general" @selected($tipeAktif === 'general')>General (Non-Event)</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" @selected($selectedEvent && $selectedEvent->id == $event->id)>{{ $event->nama_event }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="urutkan" class="mb-1 block text-sm font-medium text-tinta">Urutkan</label>
                <select id="urutkan" name="urutkan" class="{{ $kelasField }}">
                    @foreach ($urutan as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected($urutanAktif === $nilai)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-1">
                <button id="terapkan-filter" type="submit" class="flex min-h-11 items-center justify-center bg-shibori px-5 text-sm font-medium text-white underline-offset-4 hover:bg-shibori-tua hover:underline active:bg-tinta">Terapkan Filter</button>
                @if ($filterAktif)
                    <a href="{{ route('products.index') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-tinta underline underline-offset-4 hover:text-shibori">Hapus Filter</a>
                @endif
            </div>
        </form>

        <div id="daftar-produk" class="mt-6" aria-live="polite">
            @if ($products->count() > 0)
                <p class="mb-4 text-sm text-badan">Menampilkan {{ $products->firstItem() }} sampai {{ $products->lastItem() }} dari {{ $products->total() }} produk</p>

                <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>

                @if ($products->hasPages())
                    <nav aria-label="Halaman produk" class="mt-10 flex flex-wrap items-center justify-center gap-2">
                        @foreach ($products->withQueryString()->linkCollection() as $tautan)
                            @php
                                $teksTautan = $loop->first ? 'Sebelumnya' : ($loop->last ? 'Berikutnya' : $tautan['label']);
                            @endphp
                            @if ($tautan['active'])
                                <span aria-current="page" class="flex min-h-11 min-w-11 items-center justify-center bg-tinta px-3 text-sm font-medium text-white">{{ $teksTautan }}</span>
                            @elseif ($tautan['url'] === null && $tautan['label'] === '...')
                                <span class="flex min-h-11 min-w-8 items-center justify-center text-sm text-badan">...</span>
                            @elseif ($tautan['url'] === null)
                                <span aria-disabled="true" class="flex min-h-11 items-center justify-center border border-garis bg-shibori-muda px-3 text-sm text-badan">{{ $teksTautan }}</span>
                            @else
                                <a href="{{ $tautan['url'] }}" class="flex min-h-11 min-w-11 items-center justify-center border border-garis bg-white px-3 text-sm font-medium text-tinta hover:bg-shibori-muda active:bg-shibori-muda">{{ $teksTautan }}</a>
                            @endif
                        @endforeach
                    </nav>
                @endif
            @else
                <div class="border border-garis bg-white p-6">
                    @if ($filterAktif)
                        <p class="text-base font-medium text-tinta">Tidak ada produk yang cocok dengan filter ini.</p>
                        <p class="mt-1 max-w-prose text-sm text-badan">Ubah kategori, tipe katalog, atau event, atau hapus filter untuk melihat seluruh produk.</p>
                        <a href="{{ route('products.index') }}" class="mt-4 inline-flex min-h-11 items-center bg-shibori px-6 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta">Hapus Filter</a>
                    @else
                        <p class="text-base font-medium text-tinta">Belum ada produk di katalog.</p>
                        <p class="mt-1 max-w-prose text-sm text-badan">Produk akan tampil di sini setelah PO dijadwalkan. Cek kembali nanti atau lihat info jadwal PO di bagian bawah halaman.</p>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('filter-form');
            var daftar = document.getElementById('daftar-produk');
            var tombol = document.getElementById('terapkan-filter');
            var eventSelect = document.getElementById('event');
            var tipeInput = document.getElementById('tipe');
            if (!form) { return; }

            if (eventSelect && tipeInput) {
                eventSelect.addEventListener('change', function () {
                    tipeInput.value = '';
                });
            }

            var teksAwal = tombol ? tombol.textContent : '';
            form.addEventListener('submit', function () {
                if (daftar) {
                    daftar.setAttribute('aria-busy', 'true');
                    daftar.classList.add('opacity-50');
                }
                if (tombol) { tombol.textContent = 'Memuat produk...'; }
            });
            window.addEventListener('pageshow', function () {
                if (daftar) {
                    daftar.removeAttribute('aria-busy');
                    daftar.classList.remove('opacity-50');
                }
                if (tombol) { tombol.textContent = teksAwal; }
            });
        })();
    </script>
@endpush
