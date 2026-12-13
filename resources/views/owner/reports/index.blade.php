@extends('owner.layouts.app')

@section('title', 'Laporan Bisnis & Produksi')

@section('content')
<div>
    <h1>Laporan Bisnis, Produksi & Pemenuhan</h1>

    {{-- Navigasi 3 Tab Laporan --}}
    <nav>
        <a href="{{ route('owner.reports', array_merge(request()->except('page'), ['tab' => 'sales'])) }}">
            @if ($tab === 'sales') <strong>1. Penjualan & Omzet</strong> @else 1. Penjualan & Omzet @endif
        </a> |
        <a href="{{ route('owner.reports', array_merge(request()->except('page'), ['tab' => 'production'])) }}">
            @if ($tab === 'production') <strong>2. Rekap Produksi</strong> @else 2. Rekap Produksi @endif
        </a> |
        <a href="{{ route('owner.reports', array_merge(request()->except('page'), ['tab' => 'fulfillment'])) }}">
            @if ($tab === 'fulfillment') <strong>3. Pemenuhan (Ekspedisi & OTS)</strong> @else 3. Pemenuhan (Ekspedisi & OTS) @endif
        </a>
    </nav>

    <br>

    {{-- Form Multi-Filter --}}
    <section>
        <h2>Filter Data Laporan</h2>
        <form method="GET" action="{{ route('owner.reports') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div>
                <label for="q">Kata Kunci (Kode / Penerima / Resi / Customer):</label>
                <input type="text" id="q" name="q" value="{{ request('q') }}">
            </div>

            <div>
                <label for="event_id">Event:</label>
                <select id="event_id" name="event_id">
                    <option value="">Semua Event & PO General</option>
                    <option value="non_event" @selected(request('event_id')==='non_event' )>PO General (Non-Event)</option>
                    @foreach ($events as $event)
                    <option value="{{ $event->id }}" @selected((string) request('event_id')===(string) $event->id)>
                        {{ $event->nama_event }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="category_id">Kategori Produk:</label>
                <select id="category_id" name="category_id">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category_id')===(string) $category->id)>
                        {{ $category->nama_kategori }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="metode_pemenuhan">Metode Pemenuhan:</label>
                <select id="metode_pemenuhan" name="metode_pemenuhan">
                    <option value="">Semua Metode</option>
                    @foreach ($fulfillmentMethods as $method)
                    <option value="{{ $method }}" @selected(request('metode_pemenuhan')===$method)>
                        {{ $method }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="payment_status">Status Pembayaran:</label>
                <select id="payment_status" name="payment_status">
                    <option value="">Semua Status Pembayaran</option>
                    @foreach ($paymentStatuses as $status)
                    <option value="{{ $status }}" @selected(request('payment_status')===$status)>
                        {{ $status }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="order_status">Status Pesanan:</label>
                <select id="order_status" name="order_status">
                    <option value="">Semua Status Pesanan</option>
                    @foreach ($orderStatuses as $status)
                    <option value="{{ $status }}" @selected(request('order_status')===$status)>
                        {{ $status }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="date_from">Dari Tanggal:</label>
                <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}">

                <label for="date_to">Sampai Tanggal:</label>
                <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}">
            </div>

            <div style="margin-top: 8px;">
                <button type="submit">Terapkan Filter</button>
                <a href="{{ route('owner.reports', ['tab' => $tab]) }}">Reset Filter</a>
            </div>
        </form>
    </section>

    <br>

    {{-- TAB 1: PENJUALAN & OMZET --}}
    @if ($tab === 'sales')
    <section>
        <h2>Ringkasan Omzet (Sesuai Filter)</h2>
        <ul>
            <li>Total Pesanan: <strong>{{ $salesSummary['total_orders'] }}</strong></li>
            <li>Total Subtotal Produk: Rp {{ number_format($salesSummary['total_subtotal'], 0, ',', '.') }}</li>
            <li>Total Ongkos Kirim: Rp {{ number_format($salesSummary['total_ongkir'], 0, ',', '.') }}</li>
            <li>Total Omzet Keseluruhan: <strong>Rp {{ number_format($salesSummary['total_omzet'], 0, ',', '.') }}</strong></li>
        </ul>
    </section>

    <section>
        <h2>Daftar Transaksi Penjualan</h2>
        @if ($salesOrders->isEmpty())
        <p>Tidak ada transaksi yang sesuai filter.</p>
        @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Tanggal</th>
                    <th>Customer</th>
                    <th>Event</th>
                    <th>Metode</th>
                    <th>Pembayaran</th>
                    <th>Status Pesanan</th>
                    <th>Total Bayar</th>
                    <th>Rincian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($salesOrders as $order)
                <tr>
                    <td>{{ $order->kode_pesanan }}</td>
                    <td>{{ $order->created_at?->format('d M Y H:i') }}</td>
                    <td>{{ $order->user?->name ?? $order->snapshot_nama_penerima ?? '-' }}</td>
                    <td>{{ $order->event?->nama_event ?? 'PO General' }}</td>
                    <td>{{ $order->metode_pemenuhan }}</td>
                    <td>{{ $order->payment_status }}</td>
                    <td>{{ $order->order_status }}</td>
                    <td>Rp {{ number_format((float) $order->total_bayar, 0, ',', '.') }}</td>
                    <td><a href="{{ route('owner.orders.show', $order) }}">Lihat Detail</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div>{{ $salesOrders->links() }}</div>
        @endif
    </section>
    @endif

    {{-- TAB 2: REKAP PRODUKSI --}}
    @if ($tab === 'production')
    <section>
        <h2>Rekap Produksi per Produk & Varian</h2>
        @if ($productionRows->isEmpty())
        <p>Tidak ada data item produksi yang sesuai filter.</p>
        @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Nama Produk</th>
                    <th>Warna</th>
                    <th>Ukuran</th>
                    <th>Jumlah Pesanan</th>
                    <th>Total Qty</th>
                    <th>Total Nilai Produk</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($productionRows as $row)
                <tr>
                    <td>{{ $row->snapshot_nama_produk ?? '-' }}</td>
                    <td>{{ $row->snapshot_warna ?? '-' }}</td>
                    <td>{{ $row->snapshot_ukuran ?? '-' }}</td>
                    <td>{{ $row->total_orders }}</td>
                    <td><strong>{{ $row->total_qty }}</strong></td>
                    <td>Rp {{ number_format((float) $row->total_subtotal, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </section>
    @endif

    {{-- TAB 3: PEMENUHAN (EKSPEDISI & OTS) --}}
    @if ($tab === 'fulfillment')
    <section>
        <h2>Status Pemenuhan (Ekspedisi & Pengambilan OTS)</h2>
        @if ($fulfillmentOrders->isEmpty())
        <p>Tidak ada data pemenuhan yang sesuai filter.</p>
        @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Penerima</th>
                    <th>Event / Lokasi Booth</th>
                    <th>Metode</th>
                    <th>Kurir</th>
                    <th>Nomor Resi</th>
                    <th>Status Pesanan</th>
                    <th>Estimasi Selesai</th>
                    <th>Rincian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fulfillmentOrders as $order)
                <tr>
                    <td>{{ $order->kode_pesanan }}</td>
                    <td>{{ $order->snapshot_nama_penerima ?? $order->user?->name ?? '-' }}</td>
                    <td>
                        @if ($order->event)
                        {{ $order->event->nama_event }}
                        @if ($order->event->lokasi_booth_ots)
                        ({{ $order->event->lokasi_booth_ots }})
                        @endif
                        @else
                        PO General
                        @endif
                    </td>
                    <td>{{ $order->metode_pemenuhan }}</td>
                    <td>{{ $order->kurir ?? '-' }}</td>
                    <td>{{ $order->nomor_resi ?? '-' }}</td>
                    <td>{{ $order->order_status }}</td>
                    <td>{{ $order->estimasi_selesai?->format('d M Y') ?? '-' }}</td>
                    <td><a href="{{ route('owner.orders.show', $order) }}">Lihat Detail</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div>{{ $fulfillmentOrders->links() }}</div>
        @endif
    </section>
    @endif
</div>
@endsection
