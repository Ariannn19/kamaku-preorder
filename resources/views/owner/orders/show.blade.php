@extends('owner.layouts.app')

@section('title', 'Detail Transaksi ' . $order->kode_pesanan)

@section('content')
<div>
    <p>
        <a href="{{ route('owner.dashboard') }}">&larr; Dashboard Ringkasan</a> |
        <a href="{{ route('owner.reports') }}">Laporan Bisnis & Produksi</a>
    </p>

    <h1>Detail Transaksi: {{ $order->kode_pesanan }}</h1>
    <p><em>Mode Baca Saja (Read-Only) — Perubahan status pesanan hanya dapat dilakukan oleh Admin.</em></p>

    {{-- 1. Informasi Umum Pesanan --}}
    <section>
        <h2>Informasi Pesanan</h2>
        <table border="1" cellpadding="6" cellspacing="0">
            <tbody>
                <tr>
                    <th>Kode Pesanan</th>
                    <td>{{ $order->kode_pesanan }}</td>
                </tr>
                <tr>
                    <th>Tanggal Transaksi</th>
                    <td>{{ $order->created_at?->format('d M Y H:i') }} WIB</td>
                </tr>
                <tr>
                    <th>Status Pembayaran</th>
                    <td><strong>{{ $order->payment_status }}</strong></td>
                </tr>
                <tr>
                    <th>Status Pemenuhan</th>
                    <td><strong>{{ $order->order_status }}</strong></td>
                </tr>
                <tr>
                    <th>Event / Sumber PO</th>
                    <td>
                        @if ($order->event)
                        {{ $order->event->nama_event }}
                        @if ($order->event->lokasi_booth_ots)
                        (Booth: {{ $order->event->lokasi_booth_ots }})
                        @endif
                        @else
                        PO General (Non-Event)
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Estimasi Selesai</th>
                    <td>{{ $order->estimasi_selesai?->format('d M Y') ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Catatan Admin</th>
                    <td>{{ $order->catatan_admin ?? '-' }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <br>

    {{-- 2. Informasi Customer & Pengiriman / Pengambilan --}}
    <section>
        <h2>Customer & Pemenuhan</h2>
        <table border="1" cellpadding="6" cellspacing="0">
            <tbody>
                <tr>
                    <th>Akun Customer</th>
                    <td>
                        {{ $order->user?->name ?? '-' }}
                        ({{ $order->user?->email ?? '-' }} / {{ $order->user?->phone ?? '-' }})
                    </td>
                </tr>
                <tr>
                    <th>Metode Pemenuhan</th>
                    <td>{{ $order->metode_pemenuhan }}</td>
                </tr>
                <tr>
                    <th>Nama Penerima</th>
                    <td>{{ $order->snapshot_nama_penerima ?? '-' }}</td>
                </tr>
                <tr>
                    <th>No. Telepon Penerima</th>
                    <td>{{ $order->snapshot_no_telepon ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Alamat Lengkap</th>
                    <td>
                        {{ $order->snapshot_alamat_lengkap ?? '-' }}
                        {{ $order->snapshot_kode_pos ? '(' . $order->snapshot_kode_pos . ')' : '' }}
                    </td>
                </tr>
                <tr>
                    <th>Kurir & Nomor Resi</th>
                    <td>{{ $order->kurir ?? '-' }} / {{ $order->nomor_resi ?? '-' }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <br>

    {{-- 3. Rincian Item Produk & Total Pembayaran --}}
    <section>
        <h2>Rincian Item & Pembayaran</h2>
        @if ($order->items->isEmpty())
        <p>Tidak ada rincian item produk.</p>
        @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Warna</th>
                    <th>Ukuran</th>
                    <th>Harga Satuan</th>
                    <th>Qty</th>
                    <th>Subtotal Item</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->snapshot_nama_produk ?? '-' }}</td>
                    <td>{{ $item->snapshot_warna ?? '-' }}</td>
                    <td>{{ $item->snapshot_ukuran ?? '-' }}</td>
                    <td>Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</td>
                    <td>{{ $item->qty }} pcs</td>
                    <td>Rp {{ number_format((float) $item->subtotal_item, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" align="right">Subtotal Produk</th>
                    <td>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <th colspan="5" align="right">Ongkos Kirim</th>
                    <td>Rp {{ number_format((float) $order->ongkos_kirim, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <th colspan="5" align="right">Total Bayar</th>
                    <td><strong>Rp {{ number_format((float) $order->total_bayar, 0, ',', '.') }}</strong></td>
                </tr>
            </tfoot>
        </table>
        @endif
    </section>

    <br>

    {{-- 4. Riwayat Perubahan Status (Audit Trail) --}}
    <section>
        <h2>Riwayat Status Pesanan</h2>
        @if ($order->statusLogs->isEmpty())
        <p>Belum ada riwayat perubahan status.</p>
        @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Status Lama</th>
                    <th>Status Baru</th>
                    <th>Diubah Oleh</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->statusLogs as $log)
                <tr>
                    <td>{{ $log->created_at?->format('d M Y H:i') }} WIB</td>
                    <td>{{ $log->status_lama ?? '-' }}</td>
                    <td>{{ $log->status_baru }}</td>
                    <td>
                        {{ $log->changedBy?->name ?? 'Sistem' }}
                        @if ($log->changedBy?->role)
                        ({{ $log->changedBy->role }})
                        @endif
                    </td>
                    <td>{{ $log->keterangan ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </section>
</div>
@endsection