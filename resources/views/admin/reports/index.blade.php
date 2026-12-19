@extends('admin.layouts.app')

@section('title', 'Laporan Operasional')

@section('content')
@php
    $tabLabels = [
        'production' => 'Rekap Produksi',
        'fulfillment' => 'Pemenuhan Pesanan',
    ];

    $statusMeta = [
        'menunggu_pembayaran' => ['badge' => 'border-amber-400 bg-amber-50 text-amber-900'],
        'diproduksi' => ['badge' => 'border-shibori bg-shibori text-white'],
        'siap_diambil' => ['badge' => 'border-emerald-400 bg-emerald-50 text-emerald-900'],
        'dikirim' => ['badge' => 'border-sky-400 bg-sky-50 text-sky-900'],
        'selesai' => ['badge' => 'border-garis bg-kanvas text-badan'],
        'dibatalkan' => ['badge' => 'border-red-400 bg-red-50 text-red-800'],
    ];

    $paymentMeta = [
        'pending' => 'text-amber-800',
        'settlement' => 'font-semibold text-emerald-800',
        'paid' => 'font-semibold text-emerald-800',
        'expire' => 'text-red-700',
        'cancel' => 'text-red-700',
    ];

    $activeFilterCount = collect([
        request()->filled('q'),
        request()->filled('event_id'),
        request()->filled('category_id'),
        request()->filled('metode_pemenuhan'),
        request()->filled('payment_status'),
        request()->filled('order_status'),
        request()->filled('date_from'),
        request()->filled('date_to'),
        request()->boolean('exclude_cancelled'),
        request()->filled('date_by') && request('date_by') !== 'created_at',
    ])->filter()->count();

    $exportUrl = route($exportRoute, array_merge(request()->except('page'), ['tab' => $tab]));

    $totalVarian = 0;
    $totalQty = 0;
    $totalBeratProduksi = 0;
    $totalNilaiProduksi = 0;

    $isPaginator = $fulfillmentOrders instanceof \Illuminate\Pagination\AbstractPaginator;
    $pageOrders = collect();
    $totalPesananFilter = 0;
    $ekspedisiHalaman = 0;
    $otsHalaman = 0;
    $beratHalaman = 0;

    if ($tab === 'production') {
        $totalVarian = $productionRows->count();
        $totalQty = (int) $productionRows->sum('total_qty');
        $totalBeratProduksi = (int) $productionRows->sum('total_berat_gram');
        $totalNilaiProduksi = (int) $productionRows->sum('total_subtotal');
    } else {
        $pageOrders = $isPaginator ? $fulfillmentOrders->getCollection() : collect($fulfillmentOrders);
        $totalPesananFilter = $isPaginator ? $fulfillmentOrders->total() : $pageOrders->count();
        $ekspedisiHalaman = $pageOrders->where('metode_pemenuhan', 'ekspedisi')->count();
        $otsHalaman = $pageOrders->where('metode_pemenuhan', 'ots_event')->count();
        $beratHalaman = (int) $pageOrders->sum('total_berat_gram');
    }
@endphp

<div class="mx-auto max-w-6xl space-y-6 font-sans text-tinta">
    {{-- Header Halaman --}}
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-garis pb-5">
        <div>
            <h1 class="font-serif text-3xl font-semibold tracking-tight text-tinta">Laporan Operasional</h1>
            <p class="mt-1.5 text-sm text-badan">
                {{ $tab === 'production'
                    ? 'Rekapitulasi kebutuhan produksi per produk, varian, dan spesifikasi untuk tim workshop.'
                    : 'Daftar pemenuhan pesanan untuk pengecekan resi ekspedisi, jadwal selesai, dan pengambilan booth OTS.' }}
            </p>
        </div>

        <a href="{{ $exportUrl }}"
           class="inline-flex min-h-11 items-center gap-2 border border-shibori bg-white px-4 text-sm font-semibold text-shibori transition-colors hover:bg-shibori-muda">
            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-4 w-4 shrink-0"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="square"
                 stroke-linejoin="miter"
                 aria-hidden="true">
                <path d="M12 3v12" />
                <path d="m7 10 5 5 5-5" />
                <path d="M4 20h16" />
            </svg>
            <span>Ekspor Excel (.xlsx)</span>
        </a>
    </div>

    {{-- Tab Jenis Laporan --}}
    <nav aria-label="Jenis laporan operasional" class="flex flex-wrap items-center gap-2">
        @foreach ($allowedTabs as $tabKey)
            @php
                $isActive = $tab === $tabKey;
                $tabLabel = $tabLabels[$tabKey] ?? ucfirst($tabKey);
            @endphp
            <a href="{{ route($reportRoute, array_merge(request()->except('page'), ['tab' => $tabKey])) }}"
               @if ($isActive) aria-current="page" @endif
               class="inline-flex min-h-11 items-center border px-4 text-xs font-semibold transition-colors {{ $isActive ? 'border-shibori bg-shibori text-white' : 'border-garis bg-white text-tinta hover:bg-shibori-muda' }}">
                {{ $tabLabel }}
            </a>
        @endforeach
    </nav>

    {{-- Panel Filter --}}
    <section aria-labelledby="judul-filter-laporan" class="border border-garis bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis px-6 py-3.5">
            <h2 id="judul-filter-laporan" class="text-xs font-semibold uppercase tracking-wider text-tinta">
                Filter Laporan
            </h2>
            @if ($activeFilterCount > 0)
                <span class="border border-shibori/40 bg-shibori-muda px-2.5 py-0.5 text-xs font-semibold text-shibori">
                    {{ $activeFilterCount }} filter aktif
                </span>
            @endif
        </div>

        <form method="GET" action="{{ route($reportRoute) }}" class="space-y-4 p-6">
            <input type="hidden" name="tab" value="{{ $tab }}">

            {{-- Baris 1: Kata Kunci, Event, Kategori --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="filter-q" class="mb-1 block text-xs font-semibold text-badan">
                        Kata Kunci
                    </label>
                    <input type="text"
                           id="filter-q"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Cari kode pesanan, nama produk, penerima, atau resi..."
                           class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                </div>

                <div>
                    <label for="filter-event" class="mb-1 block text-xs font-semibold text-badan">
                        Event / Tipe PO
                    </label>
                    <select id="filter-event"
                            name="event_id"
                            class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="">Semua Event</option>
                        <option value="non_event" @selected(request('event_id') === 'non_event')>PO General</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}" @selected((string) request('event_id') === (string) $event->id)>
                                {{ \App\Services\ReportQueryService::formatEventLabel($event) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-category" class="mb-1 block text-xs font-semibold text-badan">
                        Kategori
                    </label>
                    <select id="filter-category"
                            name="category_id"
                            class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                                {{ $category->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Baris 2: Metode, Status Bayar, Status Pesanan, Dasar Tanggal --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="filter-metode" class="mb-1 block text-xs font-semibold text-badan">
                        Metode Pemenuhan
                    </label>
                    <select id="filter-metode"
                            name="metode_pemenuhan"
                            class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="">Semua Metode</option>
                        @foreach ($fulfillmentMethods as $method)
                            <option value="{{ $method }}" @selected(request('metode_pemenuhan') === $method)>
                                {{ $fulfillmentMethodLabels[$method] ?? $method }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-payment" class="mb-1 block text-xs font-semibold text-badan">
                        Status Pembayaran
                    </label>
                    <select id="filter-payment"
                            name="payment_status"
                            class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="">Semua Status Bayar</option>
                        @foreach ($paymentStatuses as $status)
                            <option value="{{ $status }}" @selected(request('payment_status') === $status)>
                                {{ $paymentStatusLabels[$status] ?? $status }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-order-status" class="mb-1 block text-xs font-semibold text-badan">
                        Status Pesanan
                    </label>
                    <select id="filter-order-status"
                            name="order_status"
                            class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="">Semua Status Pesanan</option>
                        @foreach ($orderStatuses as $status)
                            <option value="{{ $status }}" @selected(request('order_status') === $status)>
                                {{ $orderStatusLabels[$status] ?? $status }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-date-by" class="mb-1 block text-xs font-semibold text-badan">
                        Dasar Tanggal
                    </label>
                    <select id="filter-date-by"
                            name="date_by"
                            class="min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="created_at" @selected(request('date_by', 'created_at') === 'created_at')>Tanggal Pesan</option>
                        <option value="paid_at" @selected(request('date_by') === 'paid_at')>Tanggal Bayar</option>
                    </select>
                </div>
            </div>

            {{-- Baris 3: Rentang Tanggal, Checkbox, Tombol Aksi --}}
            <div class="flex flex-wrap items-end justify-between gap-4 border-t border-garis pt-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="filter-date-from" class="mb-1 block text-xs font-semibold text-badan">
                            Dari Tanggal
                        </label>
                        <input type="date"
                               id="filter-date-from"
                               name="date_from"
                               value="{{ request('date_from') }}"
                               class="min-h-11 border border-slate-500 bg-white px-3 text-sm tabular-nums text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                    </div>

                    <div>
                        <label for="filter-date-to" class="mb-1 block text-xs font-semibold text-badan">
                            Sampai Tanggal
                        </label>
                        <input type="date"
                               id="filter-date-to"
                               name="date_to"
                               value="{{ request('date_to') }}"
                               class="min-h-11 border border-slate-500 bg-white px-3 text-sm tabular-nums text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                    </div>

                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 border border-garis bg-kanvas px-3.5 text-xs font-medium text-tinta transition-colors hover:border-shibori">
                        <input type="checkbox"
                               name="exclude_cancelled"
                               value="1"
                               @checked(request()->boolean('exclude_cancelled'))
                               class="h-4 w-4 accent-shibori">
                        <span>Sembunyikan dibatalkan</span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($activeFilterCount > 0)
                        <a href="{{ route($reportRoute, ['tab' => $tab]) }}"
                           class="inline-flex min-h-11 items-center px-3 text-xs font-semibold text-badan underline underline-offset-4 hover:text-tinta">
                            Reset Filter
                        </a>
                    @else
                        <a href="{{ route($reportRoute, ['tab' => $tab]) }}"
                           class="inline-flex min-h-11 items-center px-3 text-xs font-medium text-badan hover:text-tinta">
                            Reset
                        </a>
                    @endif

                    <button type="submit"
                            class="inline-flex min-h-11 cursor-pointer items-center bg-shibori px-5 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </section>

    {{-- Ringkasan Angka --}}
    @if ($tab === 'production')
        <section aria-label="Ringkasan rekap produksi" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-badan">Baris Varian</p>
                <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">
                    {{ number_format($totalVarian, 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-badan">Kombinasi produk &amp; varian</p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-badan">Total Qty</p>
                <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">
                    {{ number_format($totalQty, 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-badan">Unit perlu diproduksi / dipenuhi</p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-badan">Total Berat</p>
                <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">
                    {{ number_format($totalBeratProduksi, 0, ',', '.') }} <span class="font-sans text-base font-medium text-badan">g</span>
                </p>
                <p class="mt-1 text-xs tabular-nums text-badan">
                    {{ $totalBeratProduksi >= 1000 ? '≈ ' . number_format($totalBeratProduksi / 1000, 2, ',', '.') . ' kg estimasi' : 'Estimasi total berat produk' }}
                </p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-badan">Total Nilai Produk</p>
                <p class="mt-2 font-serif text-2xl font-semibold tabular-nums text-shibori sm:text-3xl">
                    Rp {{ number_format($totalNilaiProduksi, 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-badan">Subtotal sebelum ongkos kirim</p>
            </div>
        </section>

        {{-- Tabel Rekap Produksi --}}
        <section aria-labelledby="judul-tabel-produksi" class="border border-garis bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis px-6 py-4">
                <h2 id="judul-tabel-produksi" class="font-serif text-lg font-semibold text-tinta">
                    Rekap Produksi per Varian
                </h2>
                <p class="text-xs tabular-nums text-badan">
                    Menampilkan {{ number_format($totalVarian, 0, ',', '.') }} baris
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Produk</th>
                            <th scope="col" class="px-4 py-3.5">Varian</th>
                            <th scope="col" class="px-4 py-3.5">Spesifikasi</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Pesanan</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Qty</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Berat (g)</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Total Nilai Produk (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis bg-white">
                        @forelse ($productionRows as $row)
                            <tr class="transition-colors hover:bg-kanvas">
                                <td class="px-6 py-3.5 font-medium text-tinta">
                                    {{ $row->snapshot_nama_produk ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-tinta">
                                    {{ $row->snapshot_varian ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-badan">
                                    {{ $row->snapshot_spesifikasi ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right tabular-nums text-tinta">
                                    {{ number_format((int) $row->total_orders, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-semibold tabular-nums text-tinta">
                                    {{ number_format((int) $row->total_qty, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right tabular-nums text-badan">
                                    {{ number_format((int) $row->total_berat_gram, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-right font-semibold tabular-nums text-tinta">
                                    Rp {{ number_format((int) $row->total_subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-badan">
                                    Tidak ada data produksi yang sesuai dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if ($productionRows->isNotEmpty())
                        <tfoot class="border-t-2 border-garis bg-kanvas text-sm font-semibold text-tinta">
                            <tr>
                                <td colspan="3" class="px-6 py-3.5 uppercase tracking-wider text-xs text-badan">
                                    Total Keseluruhan
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-badan">-</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right tabular-nums text-tinta">
                                    {{ number_format($totalQty, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right tabular-nums text-tinta">
                                    {{ number_format($totalBeratProduksi, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-right tabular-nums text-shibori">
                                    Rp {{ number_format($totalNilaiProduksi, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if ($productionRows->isNotEmpty())
                <div class="border-t border-garis bg-kanvas/60 px-6 py-3 text-xs text-badan">
                    Catatan: Kolom <span class="font-semibold text-tinta">Pesanan</span> dihitung per baris varian; satu pesanan dengan beberapa varian tercatat pada masing-masing baris sehingga tidak dijumlahkan di baris total.
                </div>
            @endif
        </section>
    @else
        {{-- Ringkasan Pemenuhan Pesanan --}}
        <section aria-label="Ringkasan pemenuhan pesanan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-badan">Total Pesanan</p>
                <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">
                    {{ number_format($totalPesananFilter, 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-badan">Sesuai filter aktif</p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-badan">Ekspedisi</p>
                <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">
                    {{ number_format($ekspedisiHalaman, 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-badan">Pada halaman ini</p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-badan">Ambil Booth OTS</p>
                <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">
                    {{ number_format($otsHalaman, 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-badan">Pada halaman ini</p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-badan">Estimasi Berat</p>
                <p class="mt-2 font-serif text-3xl font-semibold tabular-nums text-tinta">
                    {{ number_format($beratHalaman, 0, ',', '.') }} <span class="font-sans text-base font-medium text-badan">g</span>
                </p>
                <p class="mt-1 text-xs tabular-nums text-badan">
                    {{ $beratHalaman >= 1000 ? '≈ ' . number_format($beratHalaman / 1000, 2, ',', '.') . ' kg (halaman ini)' : 'Total halaman ini' }}
                </p>
            </div>
        </section>

        {{-- Tabel Pemenuhan Pesanan --}}
        <section aria-labelledby="judul-tabel-pemenuhan" class="border border-garis bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis px-6 py-4">
                <h2 id="judul-tabel-pemenuhan" class="font-serif text-lg font-semibold text-tinta">
                    Daftar Pemenuhan Pesanan
                </h2>
                <p class="text-xs tabular-nums text-badan">
                    @if ($isPaginator && $totalPesananFilter > 0)
                        Menampilkan {{ $fulfillmentOrders->firstItem() }}–{{ $fulfillmentOrders->lastItem() }} dari {{ number_format($totalPesananFilter, 0, ',', '.') }} pesanan
                    @else
                        {{ number_format($totalPesananFilter, 0, ',', '.') }} pesanan
                    @endif
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Kode Pesanan</th>
                            <th scope="col" class="px-4 py-3.5">Penerima</th>
                            <th scope="col" class="px-4 py-3.5">Event / Booth</th>
                            <th scope="col" class="px-4 py-3.5">Metode</th>
                            <th scope="col" class="px-4 py-3.5">Kurir</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Berat (g)</th>
                            <th scope="col" class="px-4 py-3.5">Resi</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5">Estimasi Selesai</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis bg-white">
                        @forelse ($fulfillmentOrders as $order)
                            @php
                                $badgeClass = $statusMeta[$order->order_status]['badge'] ?? 'border-garis bg-kanvas text-badan';
                                $kurirText = trim(($order->kurir ? strtoupper($order->kurir) : '') . ' ' . ($order->layanan_kurir ?? ''));
                                $paymentClass = $paymentMeta[$order->payment_status ?? ''] ?? 'text-badan';
                            @endphp
                            <tr class="transition-colors hover:bg-kanvas">
                                <td class="whitespace-nowrap px-6 py-3.5">
                                    <a href="{{ route($orderShowRoute, $order) }}"
                                       class="font-mono text-xs font-semibold tabular-nums text-shibori underline underline-offset-4 hover:text-shibori-tua">
                                        {{ $order->kode_pesanan }}
                                    </a>
                                    @if ($order->created_at)
                                        <div class="mt-0.5 text-xs tabular-nums text-badan">
                                            {{ $order->created_at->format('d M Y') }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="font-medium text-tinta">
                                        {{ $order->snapshot_nama_penerima ?? $order->user?->name ?? '-' }}
                                    </div>
                                    @if ($order->user?->email)
                                        <div class="text-xs text-badan">{{ $order->user->email }}</div>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 text-xs text-tinta">
                                    {{ \App\Services\ReportQueryService::formatEventLabel($order->event, true) }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                    @if ($order->metode_pemenuhan === 'ots_event')
                                        <span class="inline-block border border-shibori/40 bg-shibori-muda px-2 py-0.5 font-semibold text-shibori">
                                            {{ $fulfillmentMethodLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan }}
                                        </span>
                                    @else
                                        <span class="font-medium text-tinta">
                                            {{ $fulfillmentMethodLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan }}
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-tinta">
                                    {{ $kurirText ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-right tabular-nums text-badan">
                                    {{ number_format((int) $order->total_berat_gram, 0, ',', '.') }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs tabular-nums {{ $order->nomor_resi ? 'text-tinta' : 'text-badan' }}">
                                    {{ $order->nomor_resi ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                        {{ $orderStatusLabels[$order->order_status] ?? $order->order_status }}
                                    </span>
                                    @if (!empty($order->payment_status))
                                        <div class="mt-1 text-[11px] {{ $paymentClass }}">
                                            {{ $paymentStatusLabels[$order->payment_status] ?? ucfirst((string) $order->payment_status) }}
                                        </div>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-badan">
                                    {{ $order->estimasi_selesai?->format('d M Y') ?? '-' }}
                                </td>

                                <td class="whitespace-nowrap px-6 py-3.5 text-right">
                                    <a href="{{ route($orderShowRoute, $order) }}"
                                       class="inline-flex min-h-10 items-center border border-garis bg-white px-3.5 text-xs font-semibold text-tinta transition-colors hover:border-shibori hover:bg-shibori-muda">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-10 text-center text-sm text-badan">
                                    Tidak ada data pemenuhan pesanan yang sesuai dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($isPaginator && $fulfillmentOrders->hasPages())
                <div class="border-t border-garis px-6 py-4">
                    {{ $fulfillmentOrders->links() }}
                </div>
            @endif
        </section>
    @endif
</div>
@endsection