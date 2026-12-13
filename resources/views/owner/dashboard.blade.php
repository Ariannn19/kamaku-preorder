@extends('owner.layouts.app')

@section('title', 'Dashboard Owner')

@section('content')
<div>
    <header>
        <h1>Dashboard Ringkasan Bisnis</h1>
        <p>Pantauan performa penjualan Full Pre-Order, tren omzet, performa event, produk terlaris, dan kanal pemenuhan (hanya menghitung transaksi terbayar).</p>
    </header>

    <section>
        <h2>Ringkasan Penjualan — {{ $monthlySummary['month_label'] }}</h2>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Total Omzet Masuk</th>
                    <th>Penjualan Produk (Tanpa Ongkir)</th>
                    <th>Total Ongkos Kirim</th>
                    <th>Pesanan Terbayar</th>
                    <th>Total Unit Terjual</th>
                    <th>Rata-rata / Pesanan</th>
                    <th>Rincian</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Rp {{ number_format($monthlySummary['total_omzet'], 0, ',', '.') }}</strong></td>
                    <td>Rp {{ number_format($monthlySummary['penjualan_produk'], 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($monthlySummary['total_ongkir'], 0, ',', '.') }}</td>
                    <td>{{ $monthlySummary['total_pesanan'] }}</td>
                    <td>{{ $monthlySummary['total_unit'] }} pcs</td>
                    <td>Rp {{ number_format($monthlySummary['rata_rata_pesanan'], 0, ',', '.') }}</td>
                    <td>
                        <a href="{{ route('owner.reports', [
                            'payment_status' => 'settlement',
                            'date_from' => $monthlySummary['date_from'],
                            'date_to' => $monthlySummary['date_to'],
                        ]) }}">
                            Lihat Laporan Bulan Ini
                        </a>
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    <br>

    <section>
        <h2>Tren Omzet Penjualan</h2>

        <div>
            <button type="button" id="btn-trend-daily" onclick="switchRevenueTrend('daily')">
                <strong>Harian ({{ $currentMonthLabel }})</strong>
            </button>
            <button type="button" id="btn-trend-monthly" onclick="switchRevenueTrend('monthly')">
                Bulanan (12 Bulan Terakhir)
            </button>
        </div>

        <br>

        <div id="panel-trend-daily">
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pesanan Terbayar</th>
                        <th>Penjualan Produk</th>
                        <th>Total Ongkir</th>
                        <th>Total Omzet</th>
                        <th>Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dailyRevenues as $day)
                    <tr>
                        <td>{{ $day['label'] }}</td>
                        <td>{{ $day['total_orders'] }}</td>
                        <td>Rp {{ number_format($day['penjualan_produk'], 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($day['total_ongkir'], 0, ',', '.') }}</td>
                        <td><strong>Rp {{ number_format($day['total_omzet'], 0, ',', '.') }}</strong></td>
                        <td>
                            <a href="{{ route('owner.reports', [
                                    'payment_status' => 'settlement',
                                    'date_from' => $day['date'],
                                    'date_to' => $day['date'],
                                ]) }}">
                                Lihat Laporan
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div id="panel-trend-monthly" style="display: none;">
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th>Pesanan Terbayar</th>
                        <th>Penjualan Produk</th>
                        <th>Total Ongkir</th>
                        <th>Total Omzet</th>
                        <th>Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($monthlyRevenues as $month)
                    <tr>
                        <td>{{ $month['label'] }}</td>
                        <td>{{ $month['total_orders'] }}</td>
                        <td>Rp {{ number_format($month['penjualan_produk'], 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($month['total_ongkir'], 0, ',', '.') }}</td>
                        <td><strong>Rp {{ number_format($month['total_omzet'], 0, ',', '.') }}</strong></td>
                        <td>
                            <a href="{{ route('owner.reports', [
                                    'payment_status' => 'settlement',
                                    'date_from' => $month['date_from'],
                                    'date_to' => $month['date_to'],
                                ]) }}">
                                Lihat Laporan
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <br>

    <section>
        <h2>Performa Penjualan per Event & PO General</h2>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Event / Sumber PO</th>
                    <th>Lokasi Booth OTS</th>
                    <th>Pesanan Terbayar</th>
                    <th>Unit Terjual</th>
                    <th>Penjualan Produk</th>
                    <th>Total Omzet</th>
                    <th>Rincian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eventSummaries as $row)
                <tr>
                    <td>{{ $row['nama_event'] }}</td>
                    <td>{{ $row['lokasi_booth_ots'] }}</td>
                    <td>{{ $row['total_orders'] }}</td>
                    <td>{{ $row['total_qty'] }} pcs</td>
                    <td>Rp {{ number_format($row['penjualan_produk'], 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($row['total_omzet'], 0, ',', '.') }}</td>
                    <td>
                        <a href="{{ route('owner.reports', [
                                'event_id' => $row['filter_key'],
                                'payment_status' => 'settlement',
                            ]) }}">
                            Lihat Laporan
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <br>

    <section>
        <div>
            <h2>Top 5 Produk Terlaris</h2>
            @if ($topProducts->isEmpty())
            <p>Belum ada data penjualan produk terbayar.</p>
            @else
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Produk</th>
                        <th>Pesanan</th>
                        <th>Unit Terjual</th>
                        <th>Penjualan Produk</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topProducts as $index => $product)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $product->snapshot_nama_produk }}</td>
                        <td>{{ $product->total_orders }}</td>
                        <td>{{ $product->total_qty }} pcs</td>
                        <td>Rp {{ number_format((float) $product->total_penjualan, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>

        <br>

        <div>
            <h2>Penjualan per Kategori Produk</h2>
            @if ($categorySummaries->isEmpty())
            <p>Belum ada data kategori produk.</p>
            @else
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Pesanan</th>
                        <th>Unit Terjual</th>
                        <th>Penjualan Produk</th>
                        <th>Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categorySummaries as $category)
                    <tr>
                        <td>{{ $category['nama_kategori'] }}</td>
                        <td>{{ $category['total_orders'] }}</td>
                        <td>{{ $category['total_qty'] }} pcs</td>
                        <td>Rp {{ number_format($category['total_penjualan'], 0, ',', '.') }}</td>
                        <td>
                            <a href="{{ route('owner.reports', [
                                        'category_id' => $category['id'],
                                        'payment_status' => 'settlement',
                                    ]) }}">
                                Lihat Laporan
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </section>

    <br>

    <section>
        <h2>Porsi Kanal Pemenuhan (Ekspedisi vs Booth OTS)</h2>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Kanal Pemenuhan</th>
                    <th>Pesanan Terbayar</th>
                    <th>Porsi (%)</th>
                    <th>Penjualan Produk</th>
                    <th>Total Omzet</th>
                    <th>Rincian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($channelSummary as $channel)
                <tr>
                    <td>{{ $channel['label'] }}</td>
                    <td>{{ $channel['total_orders'] }}</td>
                    <td>{{ number_format($channel['percentage'], 1, ',', '.') }}%</td>
                    <td>Rp {{ number_format($channel['penjualan_produk'], 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($channel['total_omzet'], 0, ',', '.') }}</td>
                    <td>
                        <a href="{{ route('owner.reports', [
                                'metode_pemenuhan' => $channel['method_key'],
                                'payment_status' => 'settlement',
                            ]) }}">
                            Lihat Laporan
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </section>
</div>

<script>
    function switchRevenueTrend(mode) {
        const dailyPanel = document.getElementById('panel-trend-daily');
        const monthlyPanel = document.getElementById('panel-trend-monthly');
        const dailyBtn = document.getElementById('btn-trend-daily');
        const monthlyBtn = document.getElementById('btn-trend-monthly');

        if (mode === 'daily') {
            dailyPanel.style.display = 'block';
            monthlyPanel.style.display = 'none';
            dailyBtn.innerHTML = '<strong>Harian ({{ $currentMonthLabel }})</strong>';
            monthlyBtn.textContent = 'Bulanan (12 Bulan Terakhir)';
        } else {
            dailyPanel.style.display = 'none';
            monthlyPanel.style.display = 'block';
            dailyBtn.textContent = 'Harian ({{ $currentMonthLabel }})';
            monthlyBtn.innerHTML = '<strong>Bulanan (12 Bulan Terakhir)</strong>';
        }
    }
</script>
@endsection