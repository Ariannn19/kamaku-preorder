@extends('admin.layouts.app')

@section('title', 'Laporan Operasional')

@section('content')
<h1>Laporan Operasional (Placeholder)</h1>

<nav>
    @foreach ($allowedTabs as $tabKey)
    <a href="{{ route($reportRoute, array_merge(request()->except('page'), ['tab' => $tabKey])) }}">
        {{ $tabKey === 'production' ? 'Rekap Produksi' : 'Pemenuhan Pesanan' }}
    </a>
    @endforeach
</nav>

<form method="GET" action="{{ route($reportRoute) }}">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Kata kunci">

    <select name="event_id">
        <option value="">Semua Event</option>
        <option value="non_event" @selected(request('event_id')==='non_event' )>PO General</option>
        @foreach ($events as $event)
        <option value="{{ $event->id }}" @selected((string) request('event_id')===(string) $event->id)>
            {{ \App\Services\ReportQueryService::formatEventLabel($event) }}
        </option>
        @endforeach
    </select>

    <select name="category_id">
        <option value="">Semua Kategori</option>
        @foreach ($categories as $category)
        <option value="{{ $category->id }}" @selected((string) request('category_id')===(string) $category->id)>
            {{ $category->nama_kategori }}
        </option>
        @endforeach
    </select>

    <select name="metode_pemenuhan">
        <option value="">Semua Metode</option>
        @foreach ($fulfillmentMethods as $method)
        <option value="{{ $method }}" @selected(request('metode_pemenuhan')===$method)>
            {{ $fulfillmentMethodLabels[$method] ?? $method }}
        </option>
        @endforeach
    </select>

    <select name="payment_status">
        <option value="">Semua Status Bayar</option>
        @foreach ($paymentStatuses as $status)
        <option value="{{ $status }}" @selected(request('payment_status')===$status)>
            {{ $paymentStatusLabels[$status] ?? $status }}
        </option>
        @endforeach
    </select>

    <select name="order_status">
        <option value="">Semua Status Pesanan</option>
        @foreach ($orderStatuses as $status)
        <option value="{{ $status }}" @selected(request('order_status')===$status)>
            {{ $orderStatusLabels[$status] ?? $status }}
        </option>
        @endforeach
    </select>

    <select name="date_by">
        <option value="created_at" @selected(request('date_by', 'created_at' )==='created_at' )>Tanggal Pesan</option>
        <option value="paid_at" @selected(request('date_by')==='paid_at' )>Tanggal Bayar</option>
    </select>

    <input type="date" name="date_from" value="{{ request('date_from') }}">
    <input type="date" name="date_to" value="{{ request('date_to') }}">

    <label>
        <input type="checkbox" name="exclude_cancelled" value="1" @checked(request()->boolean('exclude_cancelled'))>
        Sembunyikan dibatalkan
    </label>

    <button type="submit">Terapkan Filter</button>
    <a href="{{ route($reportRoute, ['tab' => $tab]) }}">Reset</a>
    <a href="{{ route($exportRoute, array_merge(request()->except('page'), ['tab' => $tab])) }}">Ekspor Excel (.xlsx)</a>
</form>

@if ($tab === 'production')
<table>
    <thead>
        <tr>
            <th>Produk</th>
            <th>Varian</th>
            <th>Spesifikasi</th>
            <th>Pesanan</th>
            <th>Qty</th>
            <th>Berat (g)</th>
            <th>Total Nilai Produk (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($productionRows as $row)
        <tr>
            <td>{{ $row->snapshot_nama_produk ?? '-' }}</td>
            <td>{{ $row->snapshot_varian ?? '-' }}</td>
            <td>{{ $row->snapshot_spesifikasi ?? '-' }}</td>
            <td>{{ $row->total_orders }}</td>
            <td>{{ $row->total_qty }}</td>
            <td>{{ number_format((int) $row->total_berat_gram, 0, ',', '.') }}</td>
            <td>Rp {{ number_format((int) $row->total_subtotal, 0, ',', '.') }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="7">Tidak ada data.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@else
<table>
    <thead>
        <tr>
            <th>Kode Pesanan</th>
            <th>Penerima</th>
            <th>Event / Booth</th>
            <th>Metode</th>
            <th>Kurir</th>
            <th>Berat (g)</th>
            <th>Resi</th>
            <th>Status</th>
            <th>Estimasi Selesai</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($fulfillmentOrders as $order)
        <tr>
            <td>{{ $order->kode_pesanan }}</td>
            <td>{{ $order->snapshot_nama_penerima ?? $order->user?->name ?? '-' }}</td>
            <td>{{ \App\Services\ReportQueryService::formatEventLabel($order->event, true) }}</td>
            <td>{{ $fulfillmentMethodLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan }}</td>
            <td>{{ trim(($order->kurir ? strtoupper($order->kurir) : '').' '.($order->layanan_kurir ?? '')) ?: '-' }}</td>
            <td>{{ number_format((int) $order->total_berat_gram, 0, ',', '.') }}</td>
            <td>{{ $order->nomor_resi ?: '-' }}</td>
            <td>{{ $orderStatusLabels[$order->order_status] ?? $order->order_status }}</td>
            <td>{{ $order->estimasi_selesai?->format('d M Y') ?? '-' }}</td>
            <td><a href="{{ route($orderShowRoute, $order) }}">Detail</a></td>
        </tr>
        @empty
        <tr>
            <td colspan="10">Tidak ada data.</td>
        </tr>
        @endforelse
    </tbody>
</table>

{{ $fulfillmentOrders->links() }}
@endif
@endsection