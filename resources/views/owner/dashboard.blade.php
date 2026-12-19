@extends('owner.layouts.app')

@section('title', 'Dashboard Owner')

@section('content')
<div class="space-y-8">
    <div class="border-b border-garis pb-5">
        <h1 class="font-serif text-3xl font-semibold text-tinta">Dashboard Ringkasan Bisnis</h1>
        <p class="mt-1.5 max-w-3xl text-sm leading-relaxed text-badan">
            Pantauan performa penjualan Full Pre-Order, tren pembayaran, performa event, produk terlaris, dan kanal pemenuhan (hanya menghitung transaksi terbayar).
        </p>
    </div>

    {{-- 1. Ringkasan Penjualan Bulanan --}}
    <section aria-labelledby="heading-monthly-summary" class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="heading-monthly-summary" class="font-serif text-xl font-semibold text-tinta">
                    Ringkasan Penjualan: {{ $monthlySummary['month_label'] }}
                </h2>
                <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
            </div>

            <a href="{{ route('owner.reports', [
                'payment_status' => 'settlement',
                'exclude_cancelled' => '1',
                'date_by' => 'paid_at',
                'date_from' => $monthlySummary['date_from'],
                'date_to' => $monthlySummary['date_to'],
            ]) }}"
                class="inline-flex min-h-11 items-center border border-shibori bg-shibori px-4 text-sm font-medium text-white hover:bg-shibori-tua">
                Lihat Laporan Bulan Ini
            </a>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-badan">Total Pembayaran Masuk</p>
                <p class="mt-2 font-serif text-2xl font-semibold tabular-nums text-shibori">
                    Rp {{ number_format((int) ($monthlySummary['total_pembayaran'] ?? 0), 0, ',', '.') }}
                </p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-badan">Omzet (Penjualan Produk)</p>
                <p class="mt-2 font-serif text-2xl font-semibold tabular-nums text-tinta">
                    Rp {{ number_format((int) ($monthlySummary['penjualan_produk'] ?? 0), 0, ',', '.') }}
                </p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-badan">Total Ongkos Kirim</p>
                <p class="mt-2 font-serif text-2xl font-semibold tabular-nums text-tinta">
                    Rp {{ number_format((int) ($monthlySummary['total_ongkir'] ?? 0), 0, ',', '.') }}
                </p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-badan">Biaya Admin Pembayaran</p>
                <p class="mt-2 font-serif text-2xl font-semibold tabular-nums text-tinta">
                    Rp {{ number_format((int) ($monthlySummary['total_biaya_admin'] ?? 0), 0, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-badan">Pesanan Terbayar</p>
                <p class="mt-2 font-serif text-2xl font-semibold tabular-nums text-tinta">
                    {{ $monthlySummary['total_pesanan'] ?? 0 }}
                </p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-badan">Total Unit Terjual</p>
                <p class="mt-2 font-serif text-2xl font-semibold tabular-nums text-tinta">
                    {{ $monthlySummary['total_unit'] ?? 0 }} pcs
                </p>
            </div>

            <div class="border border-garis bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-badan">Rata-rata / Pesanan</p>
                <p class="mt-2 font-serif text-2xl font-semibold tabular-nums text-tinta">
                    Rp {{ number_format((int) ($monthlySummary['rata_rata_pesanan'] ?? 0), 0, ',', '.') }}
                </p>
            </div>
        </div>
    </section>

    {{-- 2. Tren Omzet Penjualan --}}
    <section aria-labelledby="heading-revenue-trend" class="border border-garis bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-garis pb-4">
            <div>
                <h2 id="heading-revenue-trend" class="font-serif text-xl font-semibold text-tinta">Tren Omzet Penjualan</h2>
                <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button"
                    id="btn-trend-daily"
                    onclick="switchRevenueTrend('daily')"
                    class="min-h-11 border border-shibori bg-shibori px-4 text-sm font-semibold text-white">
                    <strong>Harian ({{ $currentMonthLabel }})</strong>
                </button>
                <button type="button"
                    id="btn-trend-monthly"
                    onclick="switchRevenueTrend('monthly')"
                    class="min-h-11 border border-garis bg-white px-4 text-sm font-medium text-tinta hover:bg-shibori-muda">
                    Bulanan (12 Bulan Terakhir)
                </button>
            </div>
        </div>

        <div id="panel-trend-daily" class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Tanggal</th>
                        <th scope="col" class="px-4 py-3 text-right">Pesanan Terbayar</th>
                        <th scope="col" class="px-4 py-3 text-right">Penjualan Produk</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Ongkir</th>
                        <th scope="col" class="px-4 py-3 text-right">Biaya Admin</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Pembayaran</th>
                        <th scope="col" class="px-4 py-3 text-right">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($dailyRevenues as $day)
                    <tr class="hover:bg-kanvas">
                        <td class="whitespace-nowrap px-4 py-3 font-medium text-tinta">{{ $day['label'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ $day['total_orders'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($day['penjualan_produk'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($day['total_ongkir'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($day['total_biaya_admin'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($day['total_pembayaran'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('owner.reports', [
                                        'payment_status' => 'settlement',
                                        'exclude_cancelled' => '1',
                                        'date_by' => 'paid_at',
                                        'date_from' => $day['date'],
                                        'date_to' => $day['date'],
                                    ]) }}"
                                class="font-medium text-shibori underline underline-offset-4 hover:text-shibori-tua">
                                Lihat Laporan
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div id="panel-trend-monthly" style="display: none;" class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Bulan</th>
                        <th scope="col" class="px-4 py-3 text-right">Pesanan Terbayar</th>
                        <th scope="col" class="px-4 py-3 text-right">Penjualan Produk</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Ongkir</th>
                        <th scope="col" class="px-4 py-3 text-right">Biaya Admin</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Pembayaran</th>
                        <th scope="col" class="px-4 py-3 text-right">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($monthlyRevenues as $month)
                    <tr class="hover:bg-kanvas">
                        <td class="whitespace-nowrap px-4 py-3 font-medium text-tinta">{{ $month['label'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ $month['total_orders'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($month['penjualan_produk'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($month['total_ongkir'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($month['total_biaya_admin'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($month['total_pembayaran'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('owner.reports', [
                                        'payment_status' => 'settlement',
                                        'exclude_cancelled' => '1',
                                        'date_by' => 'paid_at',
                                        'date_from' => $month['date_from'],
                                        'date_to' => $month['date_to'],
                                    ]) }}"
                                class="font-medium text-shibori underline underline-offset-4 hover:text-shibori-tua">
                                Lihat Laporan
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- 3. Performa Penjualan per Event & PO General --}}
    <section aria-labelledby="heading-event-summary" class="border border-garis bg-white p-5 sm:p-6">
        <div class="border-b border-garis pb-4">
            <h2 id="heading-event-summary" class="font-serif text-xl font-semibold text-tinta">Performa Penjualan per Event &amp; PO General</h2>
            <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
        </div>

        <div class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Event / Sumber PO</th>
                        <th scope="col" class="px-4 py-3">Lokasi Booth OTS</th>
                        <th scope="col" class="px-4 py-3 text-right">Pesanan Terbayar</th>
                        <th scope="col" class="px-4 py-3 text-right">Unit Terjual</th>
                        <th scope="col" class="px-4 py-3 text-right">Penjualan Produk</th>
                        <th scope="col" class="px-4 py-3 text-right">Biaya Admin</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Pembayaran</th>
                        <th scope="col" class="px-4 py-3 text-right">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($eventSummaries as $row)
                    <tr class="hover:bg-kanvas">
                        <td class="px-4 py-3 font-medium text-tinta">
                            <span>{{ $row['nama_event'] }}</span>
                            @if (! empty($row['is_archived']))
                            <span class="ml-1.5 inline-block border border-garis bg-kanvas px-1.5 py-0.5 text-[11px] font-medium text-badan">Diarsipkan</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-badan">{{ $row['lokasi_booth_ots'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ $row['total_orders'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ $row['total_qty'] }} pcs</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($row['penjualan_produk'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($row['total_biaya_admin'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($row['total_pembayaran'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('owner.reports', [
                                        'event_id' => $row['filter_key'],
                                        'payment_status' => 'settlement',
                                        'exclude_cancelled' => '1',
                                    ]) }}"
                                class="font-medium text-shibori underline underline-offset-4 hover:text-shibori-tua">
                                Lihat Laporan
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- 4. Top 5 Produk & Penjualan per Kategori --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <section aria-labelledby="heading-top-products" class="border border-garis bg-white p-5 sm:p-6">
            <div class="border-b border-garis pb-4">
                <h2 id="heading-top-products" class="font-serif text-xl font-semibold text-tinta">Top 5 Produk Terlaris</h2>
                <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
            </div>

            @if ($topProducts->isEmpty())
            <p class="mt-5 text-sm text-badan">Belum ada data penjualan produk terbayar.</p>
            @else
            <div class="mt-5 overflow-x-auto border border-garis">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                        <tr>
                            <th scope="col" class="px-3.5 py-3">No</th>
                            <th scope="col" class="px-3.5 py-3">Nama Produk</th>
                            <th scope="col" class="px-3.5 py-3 text-right">Pesanan</th>
                            <th scope="col" class="px-3.5 py-3 text-right">Unit</th>
                            <th scope="col" class="px-3.5 py-3 text-right">Penjualan Produk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis bg-white">
                        @foreach ($topProducts as $index => $product)
                        <tr class="hover:bg-kanvas">
                            <td class="whitespace-nowrap px-3.5 py-3 font-medium tabular-nums text-badan">{{ $index + 1 }}</td>
                            <td class="px-3.5 py-3 font-medium text-tinta">{{ $product->snapshot_nama_produk }}</td>
                            <td class="whitespace-nowrap px-3.5 py-3 text-right tabular-nums text-badan">{{ $product->total_orders }}</td>
                            <td class="whitespace-nowrap px-3.5 py-3 text-right tabular-nums text-badan">{{ $product->total_qty }} pcs</td>
                            <td class="whitespace-nowrap px-3.5 py-3 text-right font-semibold tabular-nums text-tinta">
                                Rp {{ number_format((int) ($product->total_penjualan ?? 0), 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </section>

        <section aria-labelledby="heading-category-summary" class="border border-garis bg-white p-5 sm:p-6">
            <div class="border-b border-garis pb-4">
                <h2 id="heading-category-summary" class="font-serif text-xl font-semibold text-tinta">Penjualan per Kategori Produk</h2>
                <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
            </div>

            @if ($categorySummaries->isEmpty())
            <p class="mt-5 text-sm text-badan">Belum ada data kategori produk.</p>
            @else
            <div class="mt-5 overflow-x-auto border border-garis">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                        <tr>
                            <th scope="col" class="px-3.5 py-3">Kategori</th>
                            <th scope="col" class="px-3.5 py-3 text-right">Pesanan</th>
                            <th scope="col" class="px-3.5 py-3 text-right">Unit</th>
                            <th scope="col" class="px-3.5 py-3 text-right">Penjualan Produk</th>
                            <th scope="col" class="px-3.5 py-3 text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis bg-white">
                        @foreach ($categorySummaries as $category)
                        <tr class="hover:bg-kanvas">
                            <td class="px-3.5 py-3 font-medium text-tinta">{{ $category['nama_kategori'] }}</td>
                            <td class="whitespace-nowrap px-3.5 py-3 text-right tabular-nums text-badan">{{ $category['total_orders'] }}</td>
                            <td class="whitespace-nowrap px-3.5 py-3 text-right tabular-nums text-badan">{{ $category['total_qty'] }} pcs</td>
                            <td class="whitespace-nowrap px-3.5 py-3 text-right font-semibold tabular-nums text-tinta">
                                Rp {{ number_format((int) ($category['total_penjualan'] ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-3.5 py-3 text-right">
                                <a href="{{ route('owner.reports', [
                                                'category_id' => $category['id'],
                                                'payment_status' => 'settlement',
                                                'exclude_cancelled' => '1',
                                            ]) }}"
                                    class="font-medium text-shibori underline underline-offset-4 hover:text-shibori-tua">
                                    Lihat Laporan
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </section>
    </div>

    {{-- 5. Porsi Kanal Pemenuhan --}}
    <section aria-labelledby="heading-channel-summary" class="border border-garis bg-white p-5 sm:p-6">
        <div class="border-b border-garis pb-4">
            <h2 id="heading-channel-summary" class="font-serif text-xl font-semibold text-tinta">Porsi Kanal Pemenuhan (Ekspedisi vs Booth OTS)</h2>
            <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
        </div>

        <div class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kanal Pemenuhan</th>
                        <th scope="col" class="px-4 py-3 text-right">Pesanan Terbayar</th>
                        <th scope="col" class="px-4 py-3 text-right">Porsi (%)</th>
                        <th scope="col" class="px-4 py-3 text-right">Penjualan Produk</th>
                        <th scope="col" class="px-4 py-3 text-right">Biaya Admin</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Pembayaran</th>
                        <th scope="col" class="px-4 py-3 text-right">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($channelSummary as $channel)
                    @php
                    $channelWidth = min(100, max(0, (float) $channel['percentage']));
                    @endphp
                    <tr class="hover:bg-kanvas">
                        <td class="px-4 py-3 font-medium text-tinta">{{ $channel['label'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ $channel['total_orders'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-tinta">
                            <span class="inline-flex items-center gap-2">
                                <span class="hidden h-2 w-16 bg-shibori-muda sm:inline-block" aria-hidden="true">
                                    <span class="block h-full bg-shibori" @style(['width: ' . $channelWidth . ' %'])></span>
                                </span>
                                <span class="font-medium">{{ number_format($channel['percentage'], 1, ',', '.') }}%</span>
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($channel['penjualan_produk'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($channel['total_biaya_admin'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($channel['total_pembayaran'] ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('owner.reports', [
                                        'metode_pemenuhan' => $channel['method_key'],
                                        'payment_status' => 'settlement',
                                        'exclude_cancelled' => '1',
                                    ]) }}"
                                class="font-medium text-shibori underline underline-offset-4 hover:text-shibori-tua">
                                Lihat Laporan
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
    function switchRevenueTrend(mode) {
        const dailyPanel = document.getElementById('panel-trend-daily');
        const monthlyPanel = document.getElementById('panel-trend-monthly');
        const dailyBtn = document.getElementById('btn-trend-daily');
        const monthlyBtn = document.getElementById('btn-trend-monthly');

        const activeClasses = ['border-shibori', 'bg-shibori', 'font-semibold', 'text-white'];
        const inactiveClasses = ['border-garis', 'bg-white', 'font-medium', 'text-tinta', 'hover:bg-shibori-muda'];

        if (mode === 'daily') {
            dailyPanel.style.display = 'block';
            monthlyPanel.style.display = 'none';
            dailyBtn.innerHTML = '<strong>Harian ({{ $currentMonthLabel }})</strong>';
            monthlyBtn.textContent = 'Bulanan (12 Bulan Terakhir)';
            dailyBtn.classList.remove(...inactiveClasses);
            dailyBtn.classList.add(...activeClasses);
            monthlyBtn.classList.remove(...activeClasses);
            monthlyBtn.classList.add(...inactiveClasses);
        } else {
            dailyPanel.style.display = 'none';
            monthlyPanel.style.display = 'block';
            dailyBtn.textContent = 'Harian ({{ $currentMonthLabel }})';
            monthlyBtn.innerHTML = '<strong>Bulanan (12 Bulan Terakhir)</strong>';
            monthlyBtn.classList.remove(...inactiveClasses);
            monthlyBtn.classList.add(...activeClasses);
            dailyBtn.classList.remove(...activeClasses);
            dailyBtn.classList.add(...inactiveClasses);
        }
    }
</script>
@endsection