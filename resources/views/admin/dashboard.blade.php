@extends('admin.layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
<div class="max-w-6xl mx-auto p-6 text-neutral-900 font-sans space-y-6">
    {{-- Header & Aksi Cepat --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Ringkasan Operasional KamaKu</h1>
            <p class="text-sm text-gray-500 mt-0.5">
                Pantau antrean produksi PO, pengambilan booth OTS, dan ketersediaan kuota varian produk.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (Route::has('admin.products.create'))
                <a href="{{ route('admin.products.create') }}"
                   class="inline-flex items-center gap-1.5 bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-medium px-3.5 py-2.5 rounded-lg transition">
                    <span>+</span>
                    <span>Produk PO Baru</span>
                </a>
            @endif

            @if (Route::has('admin.orders.index'))
                <a href="{{ route('admin.orders.index') }}"
                   class="inline-flex items-center border border-gray-300 bg-white hover:bg-gray-100 text-neutral-900 text-xs font-medium px-3.5 py-2.5 rounded-lg transition">
                    Kelola Semua Pesanan
                </a>
            @endif

            <a href="{{ route('admin.events.index') }}"
               class="inline-flex items-center border border-gray-300 bg-white hover:bg-gray-100 text-neutral-900 text-xs font-medium px-3.5 py-2.5 rounded-lg transition">
                Master Event
            </a>
        </div>
    </div>

    {{-- Kartu Statistik Operasional (4 Kolom) --}}
    <section aria-label="Statistik Operasional" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Perlu Diproduksi</p>
            <p class="mt-2 text-3xl font-bold text-neutral-900">{{ $stats['perlu_diproduksi'] }}</p>
            <p class="mt-1 text-xs text-gray-500">Pesanan lunas menunggu produksi/kirim</p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Siap Diambil (OTS)</p>
            <p class="mt-2 text-3xl font-bold text-neutral-900">{{ $stats['siap_diambil_ots'] }}</p>
            <p class="mt-1 text-xs text-gray-500">Menunggu pengambilan pelanggan di booth</p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Menunggu Pembayaran</p>
            <p class="mt-2 text-3xl font-bold text-neutral-900">{{ $stats['menunggu_pembayaran'] }}</p>
            <p class="mt-1 text-xs text-gray-500">Kuota sementara terkunci (batas 1 jam)</p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Katalog PO Aktif</p>
            <p class="mt-2 text-3xl font-bold text-neutral-900">{{ $activeProductsCount }}</p>
            <p class="mt-1 text-xs text-gray-500">Produk sedang membuka pre-order</p>
        </div>
    </section>

    {{-- Grid Utama: Antrean Pesanan & Pantauan Kuota Varian --}}
    <div class="grid gap-6 lg:grid-cols-[1.45fr_1fr]">
        {{-- Panel Kiri: Antrean Pesanan Perlu Tindak Lanjut --}}
        <section class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold">Antrean Pesanan Perlu Diproses</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Pesanan berstatus Sedang Diproduksi dan Siap Diambil di Booth OTS.</p>
                </div>
                @if (Route::has('admin.orders.index'))
                    <a href="{{ route('admin.orders.index', ['status' => 'diproduksi']) }}" class="text-xs font-medium text-neutral-900 hover:underline">
                        Lihat semua &rarr;
                    </a>
                @endif
            </div>

            <div class="divide-y divide-gray-200">
                @forelse ($actionableOrders as $order)
                    <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 hover:bg-gray-50/60 transition">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-neutral-900">{{ $order->kode_pesanan }}</span>
                                @if ($order->order_status === 'siap_diambil')
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded border border-emerald-300 bg-emerald-50 text-emerald-800">
                                        Siap Diambil OTS
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded bg-neutral-900 text-white">
                                        Sedang Diproduksi
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-600 mt-1">
                                <strong class="text-neutral-900">{{ $order->snapshot_nama_penerima ?? $order->user?->name ?? '-' }}</strong>
                                &middot; {{ $order->items->sum('qty') }} pcs
                                &middot; {{ $order->metode_pemenuhan === 'ots_event' ? 'Ambil Booth OTS' : 'Ekspedisi (' . ($order->kurir ?? '-') . ')' }}
                            </p>
                            @if ($order->estimasi_selesai)
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    Target selesai: {{ $order->estimasi_selesai->format('d M Y') }}
                                </p>
                            @endif
                        </div>

                        @if (Route::has('admin.orders.show'))
                            <a href="{{ route('admin.orders.show', $order) }}"
                               class="px-3 py-1.5 text-xs font-medium border border-gray-300 rounded-md hover:bg-gray-100">
                                Kelola
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-sm text-gray-500">
                        Tidak ada pesanan yang menunggu produksi atau pengambilan booth saat ini.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Panel Kanan: Pantauan Kuota Varian Produk --}}
        <section class="bg-white border border-gray-200 rounded-xl overflow-hidden h-fit">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold">Pantauan Kuota Varian PO</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Varian dengan tingkat pemakaian kuota tertinggi.</p>
                </div>
                @if (Route::has('admin.products.index'))
                    <a href="{{ route('admin.products.index') }}" class="text-xs font-medium text-neutral-900 hover:underline">
                        Katalog &rarr;
                    </a>
                @endif
            </div>

            <div class="divide-y divide-gray-200">
                @forelse ($criticalVariants as $variant)
                    @php
                        $kuotaPo = max(1, (int) $variant->kuota_po);
                        $terpakai = (int) $variant->kuota_terpakai;
                        $sisa = max(0, $kuotaPo - $terpakai);
                        $persen = min(100, (int) round(($terpakai / $kuotaPo) * 100));
                    @endphp
                    <div class="px-6 py-3.5 space-y-1.5">
                        <div class="flex items-start justify-between gap-2 text-xs">
                            <div>
                                <p class="font-semibold text-neutral-900">{{ $variant->product?->nama_produk ?? '-' }}</p>
                                <p class="text-gray-500">{{ $variant->warna }} &middot; Ukuran {{ $variant->ukuran }}</p>
                            </div>
                            <span class="font-mono font-semibold {{ $sisa === 0 ? 'text-red-600' : 'text-neutral-900' }}">
                                {{ $terpakai }}/{{ $kuotaPo }}
                            </span>
                        </div>

                        <div class="w-full h-1.5 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full {{ $persen >= 90 ? 'bg-red-600' : 'bg-neutral-900' }}" style="width: {{ $persen }}%"></div>
                        </div>

                        <p class="text-[11px] {{ $sisa === 0 ? 'text-red-600 font-medium' : 'text-gray-500' }}">
                            {{ $sisa === 0 ? 'Kuota penuh' : "Sisa {$sisa} pcs ({$persen}% terisi)" }}
                        </p>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-xs text-gray-500">
                        Belum ada varian produk aktif yang menggunakan batas kuota PO.
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Jadwal Event Aktif / Terdekat --}}
    <section class="bg-white border border-gray-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-base font-semibold">Jadwal Event &amp; Lokasi Booth OTS</h2>
            <a href="{{ route('admin.events.index') }}" class="text-xs font-medium text-neutral-900 hover:underline">
                Kelola Event &rarr;
            </a>
        </div>

        <div class="divide-y divide-gray-200">
            @forelse ($upcomingEvents as $event)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-neutral-900">{{ $event->nama_event }}</span>
                            @if ($event->is_active)
                                <span class="px-2 py-0.5 text-[11px] font-medium rounded bg-neutral-900 text-white">Sedang Berlangsung</span>
                            @else
                                <span class="px-2 py-0.5 text-[11px] font-medium rounded border border-gray-300 bg-gray-50 text-gray-700">Akan Datang</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-600 mt-0.5">
                            Booth OTS: <strong class="text-neutral-800">{{ $event->lokasi_booth_ots }}</strong> &middot;
                            {{ $event->products_count }} produk terhubung
                        </p>
                    </div>
                    <span class="text-xs text-gray-600">
                        {{ $event->tanggal_mulai?->format('d M Y') }} &ndash; {{ $event->tanggal_berakhir?->format('d M Y') }}
                    </span>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-xs text-gray-500">
                    Tidak ada jadwal event aktif atau mendatang.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection