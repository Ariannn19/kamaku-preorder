@extends('admin.layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
<div class="mx-auto max-w-6xl space-y-8 font-sans text-tinta">
    {{-- Header & Aksi Cepat --}}
    <div class="flex flex-col justify-between gap-4 border-b border-garis pb-5 lg:flex-row lg:items-center">
        <div>
            <h1 class="font-serif text-3xl font-semibold tracking-tight text-tinta">Ringkasan Operasional KamaKu</h1>
            <p class="mt-1.5 text-sm text-badan">
                Pantau antrean produksi PO, pengambilan booth OTS, dan ketersediaan quantity varian produk.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if (Route::has('admin.products.create'))
                <a href="{{ route('admin.products.create') }}"
                   class="inline-flex min-h-11 items-center gap-2 bg-shibori px-4 text-xs font-semibold text-white transition-colors hover:bg-shibori-tua">
                    <span aria-hidden="true">+</span>
                    <span>Produk PO Baru</span>
                </a>
            @endif

            @if (Route::has('admin.orders.index'))
                <a href="{{ route('admin.orders.index') }}"
                   class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                    Kelola Semua Pesanan
                </a>
            @endif

            <a href="{{ route('admin.events.index') }}"
               class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                Master Event
            </a>
        </div>
    </div>

    {{-- Kartu Statistik Operasional (4 Kolom) --}}
    <section aria-label="Statistik Operasional" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="border border-garis bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-badan">Perlu Diproduksi</p>
            <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-shibori">{{ $stats['perlu_diproduksi'] }}</p>
            <p class="mt-1 text-xs text-badan">Pesanan lunas menunggu produksi/kirim</p>
        </div>

        <div class="border border-garis bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-badan">Siap Diambil (OTS)</p>
            <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">{{ $stats['siap_diambil_ots'] }}</p>
            <p class="mt-1 text-xs text-badan">Menunggu pengambilan pelanggan di booth</p>
        </div>

        <div class="border border-garis bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-badan">Menunggu Pembayaran</p>
            <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">{{ $stats['menunggu_pembayaran'] }}</p>
            <p class="mt-1 text-xs text-badan">Quantity sementara terkunci (batas 1 jam)</p>
        </div>

        <div class="border border-garis bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-badan">Katalog PO Aktif</p>
            <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">{{ $activeProductsCount }}</p>
            <p class="mt-1 text-xs text-badan">Produk sedang membuka pre-order</p>
        </div>
    </section>

    {{-- Grid Utama: Antrean Pesanan & Pantauan Quantity Varian --}}
    <div class="grid gap-6 lg:grid-cols-[1.45fr_1fr]">
        {{-- Panel Kiri: Antrean Pesanan Perlu Tindak Lanjut --}}
        <section aria-labelledby="heading-antrean-pesanan" class="border border-garis bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-garis px-6 py-4">
                <div>
                    <h2 id="heading-antrean-pesanan" class="font-serif text-lg font-semibold text-tinta">Antrean Pesanan Perlu Diproses</h2>
                    <p class="mt-0.5 text-xs text-badan">Pesanan berstatus Sedang Diproduksi dan Siap Diambil di Booth OTS.</p>
                </div>
                @if (Route::has('admin.orders.index'))
                    <a href="{{ route('admin.orders.index', ['status' => 'diproduksi']) }}"
                       class="shrink-0 text-xs font-semibold text-shibori underline underline-offset-4 hover:text-shibori-tua">
                        Lihat semua
                    </a>
                @endif
            </div>

            <div class="divide-y divide-garis">
                @forelse ($actionableOrders as $order)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 transition-colors hover:bg-kanvas">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold tabular-nums text-tinta">{{ $order->kode_pesanan }}</span>
                                @if ($order->order_status === 'siap_diambil')
                                    <span class="border border-emerald-400 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-900">
                                        Siap Diambil OTS
                                    </span>
                                @else
                                    <span class="border border-shibori bg-shibori-muda px-2 py-0.5 text-[11px] font-semibold text-shibori">
                                        Sedang Diproduksi
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-xs text-badan">
                                <strong class="font-semibold text-tinta">{{ $order->snapshot_nama_penerima ?? $order->user?->name ?? '-' }}</strong>
                                &middot; {{ $order->items->sum('qty') }} pcs
                                &middot; {{ $order->metode_pemenuhan === 'ots_event' ? 'Ambil Booth OTS' : 'Ekspedisi (' . ($order->kurir ?? '-') . ')' }}
                            </p>
                            @if ($order->order_status === 'diproduksi' && $order->estimasi_selesai)
                                <p class="mt-0.5 text-[11px] tabular-nums text-badan">
                                    Est. produksi: {{ $order->estimasi_selesai->format('d M Y') }}
                                </p>
                            @endif
                        </div>

                        @if (Route::has('admin.orders.show'))
                            <a href="{{ route('admin.orders.show', $order) }}"
                               class="inline-flex min-h-10 items-center border border-garis bg-white px-3.5 text-xs font-semibold text-tinta transition-colors hover:border-shibori hover:bg-shibori-muda">
                                Kelola
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-sm text-badan">
                        Tidak ada pesanan yang menunggu produksi atau pengambilan booth saat ini.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Panel Kanan: Pantauan Quantity Detail Varian Produk --}}
        <section aria-labelledby="heading-quantity-varian" class="h-fit border border-garis bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-garis px-6 py-4">
                <div>
                    <h2 id="heading-quantity-varian" class="font-serif text-lg font-semibold text-tinta">Pantauan Quantity PO</h2>
                    <p class="mt-0.5 text-xs text-badan">Detail varian dengan tingkat pemakaian quantity tertinggi.</p>
                </div>
                @if (Route::has('admin.products.index'))
                    <a href="{{ route('admin.products.index') }}"
                       class="shrink-0 text-xs font-semibold text-shibori underline underline-offset-4 hover:text-shibori-tua">
                        Katalog
                    </a>
                @endif
            </div>

            <div class="divide-y divide-garis">
                @forelse ($criticalVariants as $detail)
                    @php
                        $quantityPo = max(1, (int) $detail->quantity);
                        $terpakai = (int) $detail->quantity_terpakai;
                        $sisa = max(0, $quantityPo - $terpakai);
                        $persen = min(100, (int) round(($terpakai / $quantityPo) * 100));
                    @endphp
                    <div class="space-y-1.5 px-6 py-3.5">
                        <div class="flex items-start justify-between gap-2 text-xs">
                            <div>
                                <p class="font-semibold text-tinta">{{ $detail->variant?->product?->nama_produk ?? '-' }}</p>
                                <p class="text-badan">{{ $detail->variant?->nama_varian ?? '-' }} &middot; {{ $detail->spesifikasi }}</p>
                            </div>
                            <span class="font-mono font-semibold tabular-nums {{ $sisa === 0 ? 'text-red-700' : 'text-tinta' }}">
                                {{ $terpakai }}/{{ $quantityPo }}
                            </span>
                        </div>

                        <div class="h-1.5 w-full overflow-hidden bg-shibori-muda" aria-hidden="true">
                            <div class="h-full {{ $persen >= 90 ? 'bg-red-700' : 'bg-shibori' }}" style="width: {{ $persen }}%"></div>
                        </div>

                        <p class="text-[11px] {{ $sisa === 0 ? 'font-semibold text-red-700' : 'text-badan' }}">
                            {{ $sisa === 0 ? 'Quantity habis' : "Sisa {$sisa} pcs ({$persen}% terisi)" }}
                        </p>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-xs text-badan">
                        Belum ada detail varian produk aktif yang menggunakan batas quantity PO.
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Jadwal Event Aktif / Terdekat --}}
    <section aria-labelledby="heading-jadwal-event" class="border border-garis bg-white">
        <div class="flex items-center justify-between border-b border-garis px-6 py-4">
            <h2 id="heading-jadwal-event" class="font-serif text-lg font-semibold text-tinta">Jadwal Event &amp; Lokasi Booth OTS</h2>
            <a href="{{ route('admin.events.index') }}"
               class="text-xs font-semibold text-shibori underline underline-offset-4 hover:text-shibori-tua">
                Kelola Event
            </a>
        </div>

        <div class="divide-y divide-garis">
            @forelse ($upcomingEvents as $event)
                <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 text-sm">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-tinta">{{ $event->nama_event }}</span>
                            @if ($event->is_active)
                                <span class="bg-shibori px-2 py-0.5 text-[11px] font-semibold text-white">Sedang Berlangsung</span>
                            @else
                                <span class="border border-shibori bg-shibori-muda px-2 py-0.5 text-[11px] font-semibold text-shibori">Akan Datang</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-badan">
                            Booth OTS: <strong class="font-semibold text-tinta">{{ $event->lokasi_booth_ots }}</strong> &middot;
                            {{ $event->products_count }} produk terhubung
                        </p>
                    </div>
                    <span class="text-xs tabular-nums text-badan">
                        {{ $event->tanggal_mulai?->format('d M Y') }} s.d. {{ $event->tanggal_berakhir?->format('d M Y') }}
                    </span>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-xs text-badan">
                    Tidak ada jadwal event aktif atau mendatang.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
