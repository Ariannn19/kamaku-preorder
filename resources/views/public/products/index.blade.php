@extends('layouts.app')

@section('title', ($selectedEvent ? $selectedEvent->nama_event : 'Etalase Katalog').' | KamaKu')
@section('description', 'Etalase katalog KamaKu. Saring berdasarkan kategori atau event, lalu urutkan sesuai kebutuhan.')

@section('content')
    @php
        $banner = file_exists(public_path('images/banner-kamaku.jpg')) ? asset('images/banner-kamaku.jpg') : null;
        $urutan = [
            'terbaru' => 'Terbaru',
            'harga_terendah' => 'Harga Terendah',
            'harga_tertinggi' => 'Harga Tertinggi',
        ];
        $urutanAktif = request('urutkan', 'terbaru');
        $filterAktif = request()->filled('kategori') || $selectedEvent || $urutanAktif !== 'terbaru';
        $kelasField = 'h-11 w-full border border-stone-300 bg-white px-3 text-sm text-tinta';
    @endphp

    <x-hero-banner :event="$selectedEvent" :image="$banner" />

    <section aria-labelledby="etalase-title" class="mt-12">
        <h2 id="etalase-title" class="font-serif text-2xl font-semibold text-tinta">
            {{ $selectedEvent ? 'Produk '.$selectedEvent->nama_event : 'Etalase Katalog KamaKu' }}
        </h2>
        <span aria-hidden="true" class="mt-3 block h-0.5 w-12 bg-sogan"></span>

        @if ($errors->any())
            <div role="alert" class="mt-6 border border-stone-300 bg-white p-4 text-sm text-tinta">
                <p class="font-medium">Filter tidak bisa diterapkan.</p>
                <ul class="mt-1 list-disc pl-5 text-stone-700">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('products.index') }}" class="mt-2 inline-flex min-h-11 items-center underline underline-offset-4 hover:text-sogan">Kembali ke katalog tanpa filter</a>
            </div>
        @endif

        <form id="filter-form" method="GET" action="{{ route('products.index') }}" class="mt-6 grid gap-4 border border-stone-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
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
                <label for="event" class="mb-1 block text-sm font-medium text-tinta">Event</label>
                <select id="event" name="event" class="{{ $kelasField }}">
                    <option value="">Semua Event</option>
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
                <button id="terapkan-filter" type="submit" class="flex min-h-11 items-center justify-center bg-sogan px-5 text-sm font-medium text-white underline-offset-4 hover:bg-sogan-tua hover:underline active:bg-tinta">Terapkan Filter</button>
                @if ($filterAktif)
                    <a href="{{ route('products.index') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-tinta underline underline-offset-4 hover:text-sogan">Hapus Filter</a>
                @endif
            </div>
        </form>

        <div id="daftar-produk" class="mt-6" aria-live="polite">
            @if ($products->count() > 0)
                <p class="mb-4 text-sm text-stone-600">Menampilkan {{ $products->firstItem() }} sampai {{ $products->lastItem() }} dari {{ $products->total() }} produk</p>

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
                                <span class="flex min-h-11 min-w-8 items-center justify-center text-sm text-stone-600">...</span>
                            @elseif ($tautan['url'] === null)
                                <span aria-disabled="true" class="flex min-h-11 items-center justify-center border border-stone-200 bg-stone-100 px-3 text-sm text-stone-600">{{ $teksTautan }}</span>
                            @else
                                <a href="{{ $tautan['url'] }}" class="flex min-h-11 min-w-11 items-center justify-center border border-stone-300 bg-white px-3 text-sm font-medium text-tinta hover:bg-stone-100 active:bg-stone-200">{{ $teksTautan }}</a>
                            @endif
                        @endforeach
                    </nav>
                @endif
            @else
                <div class="border border-stone-200 bg-white p-6">
                    @if ($filterAktif)
                        <p class="text-base font-medium text-tinta">Tidak ada produk yang cocok dengan filter ini.</p>
                        <p class="mt-1 max-w-prose text-sm text-stone-700">Ubah kategori atau event, atau hapus filter untuk melihat seluruh produk.</p>
                        <a href="{{ route('products.index') }}" class="mt-4 inline-flex min-h-11 items-center bg-sogan px-6 text-sm font-medium text-white hover:bg-sogan-tua active:bg-tinta">Hapus Filter</a>
                    @else
                        <p class="text-base font-medium text-tinta">Belum ada produk di katalog.</p>
                        <p class="mt-1 max-w-prose text-sm text-stone-700">Produk akan tampil di sini setelah PO dijadwalkan. Cek kembali nanti atau lihat info jadwal PO di bagian bawah halaman.</p>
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
            if (!form) { return; }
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
