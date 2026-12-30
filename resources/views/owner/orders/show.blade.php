@extends('owner.layouts.app')

@section('title', 'Detail Transaksi ' . $order->kode_pesanan)

@section('content')
<div class="space-y-8">
    <div class="border-b border-garis pb-5">
        <nav aria-label="Breadcrumb" class="text-xs text-badan">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('owner.dashboard') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Dashboard Ringkasan</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('owner.reports') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Laporan Bisnis &amp; Produksi</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="font-mono font-medium text-tinta">{{ $order->kode_pesanan }}</li>
            </ol>
        </nav>

        <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Detail Transaksi: <span class="font-mono text-2xl tabular-nums">{{ $order->kode_pesanan }}</span></h1>

        <p role="note" class="mt-3 border border-shibori/30 bg-shibori-muda px-4 py-2.5 text-xs font-medium text-tinta">
            Mode Baca Saja (Read-Only): Perubahan status pesanan hanya dapat dilakukan oleh Admin.
        </p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- 1. Informasi Umum Pesanan --}}
        <section aria-labelledby="heading-info-pesanan" class="border border-garis bg-white p-5 sm:p-6">
            <h2 id="heading-info-pesanan" class="font-serif text-xl font-semibold text-tinta">Informasi Pesanan</h2>
            <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>

            <div class="mt-5 overflow-x-auto border border-garis">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <tbody class="divide-y divide-garis bg-white">
                        <tr>
                            <th scope="row" class="w-44 bg-kanvas px-4 py-3 font-medium text-badan">Kode Pesanan</th>
                            <td class="px-4 py-3 font-mono font-semibold tabular-nums text-tinta">{{ $order->kode_pesanan }}</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Tanggal Transaksi</th>
                            <td class="px-4 py-3 tabular-nums text-tinta">{{ $order->created_at?->format('d M Y H:i') }} WIB</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Tanggal Bayar</th>
                            <td class="px-4 py-3 tabular-nums text-tinta">
                                {{ $order->paid_at ? \Carbon\Carbon::parse($order->paid_at)->format('d M Y H:i') . ' WIB' : '-' }}
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Metode Pembayaran</th>
                            <td class="px-4 py-3 text-tinta">{{ \App\Services\ReportQueryService::formatPaymentMethod($order->metode_pembayaran) }}</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Status Pembayaran</th>
                            <td class="px-4 py-3">
                                <span class="border border-garis bg-kanvas px-2.5 py-0.5 text-xs font-semibold text-tinta">{{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Status Pemenuhan</th>
                            <td class="px-4 py-3">
                                <span class="border border-shibori bg-shibori-muda px-2.5 py-0.5 text-xs font-semibold text-shibori">{{ $orderStatusLabels[$order->order_status] ?? $order->order_status }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Event / Sumber PO</th>
                            <td class="px-4 py-3 text-tinta">{{ \App\Services\ReportQueryService::formatEventLabel($order->event, true) }}</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Estimasi Selesai</th>
                            <td class="px-4 py-3 tabular-nums text-tinta">{{ $order->estimasi_selesai?->format('d M Y') ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Catatan Admin</th>
                            <td class="px-4 py-3 text-tinta">{{ $order->catatan_admin ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 2. Informasi Customer & Pengiriman / Pengambilan --}}
        <section aria-labelledby="heading-customer-pemenuhan" class="border border-garis bg-white p-5 sm:p-6">
            <h2 id="heading-customer-pemenuhan" class="font-serif text-xl font-semibold text-tinta">Customer &amp; Pemenuhan</h2>
            <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>

            <div class="mt-5 overflow-x-auto border border-garis">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <tbody class="divide-y divide-garis bg-white">
                        <tr>
                            <th scope="row" class="w-44 bg-kanvas px-4 py-3 font-medium text-badan">Akun Customer</th>
                            <td class="px-4 py-3 text-tinta">
                                <span class="font-medium">{{ $order->user?->name ?? '-' }}</span>
                                <span class="block text-xs text-badan">({{ $order->user?->email ?? '-' }} / {{ $order->user?->phone ?? '-' }})</span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Metode Pemenuhan</th>
                            <td class="px-4 py-3 font-medium text-tinta">{{ $fulfillmentMethodLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan }}</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Nama Penerima</th>
                            <td class="px-4 py-3 text-tinta">{{ $order->snapshot_nama_penerima ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">No. Telepon Penerima</th>
                            <td class="px-4 py-3 tabular-nums text-tinta">{{ $order->snapshot_no_telepon ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Alamat Lengkap</th>
                            <td class="px-4 py-3 leading-relaxed text-tinta">
                                {{ $order->snapshot_alamat_lengkap ?? '-' }}
                                {{ $order->snapshot_kode_pos ? '(' . $order->snapshot_kode_pos . ')' : '' }}
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Total Berat</th>
                            <td class="px-4 py-3 tabular-nums text-tinta">{{ number_format((int) ($order->total_berat_gram ?? 0), 0, ',', '.') }} g</td>
                        </tr>
                        <tr>
                            <th scope="row" class="bg-kanvas px-4 py-3 font-medium text-badan">Kurir &amp; Nomor Resi</th>
                            <td class="px-4 py-3 text-tinta">
                                {{ trim(($order->kurir ? strtoupper($order->kurir) : '') . ' ' . ($order->layanan_kurir ?? '')) ?: '-' }}
                                @if ($order->estimasi_pengiriman)
                                <span class="text-xs text-badan">({{ $order->estimasi_pengiriman }})</span>
                                @endif
                                / <span class="font-mono">{{ $order->nomor_resi ?: '-' }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- 3. Rincian Item Produk & Total Pembayaran --}}
    <section aria-labelledby="heading-rincian-item" class="border border-garis bg-white p-5 sm:p-6">
        <h2 id="heading-rincian-item" class="font-serif text-xl font-semibold text-tinta">Rincian Item &amp; Pembayaran</h2>
        <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>

        @if ($order->items->isEmpty())
        <p class="mt-5 text-sm text-badan">Tidak ada rincian item produk.</p>
        @else
        <div class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Produk</th>
                        <th scope="col" class="px-4 py-3">Varian</th>
                        <th scope="col" class="px-4 py-3">Spesifikasi</th>
                        <th scope="col" class="px-4 py-3 text-right">Harga Asli</th>
                        <th scope="col" class="px-4 py-3 text-right">Harga Satuan</th>
                        <th scope="col" class="px-4 py-3 text-right">Berat (g)</th>
                        <th scope="col" class="px-4 py-3 text-right">Qty</th>
                        <th scope="col" class="px-4 py-3 text-right">Subtotal Item</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($order->items as $item)
                    <tr class="hover:bg-kanvas">
                        <td class="px-4 py-3 font-medium text-tinta">{{ $item->snapshot_nama_produk ?? '-' }}</td>
                        <td class="px-4 py-3 text-badan">{{ $item->snapshot_varian ?? '-' }}</td>
                        <td class="px-4 py-3 text-badan">{{ $item->snapshot_spesifikasi ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($item->snapshot_harga_asli ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($item->snapshot_harga_satuan ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ number_format((int) ($item->snapshot_berat_gram ?? 0), 0, ',', '.') }} g</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ $item->qty }} pcs</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums text-tinta">Rp {{ number_format((int) ($item->subtotal_item ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="divide-y divide-garis border-t border-garis bg-kanvas">
                    <tr>
                        <th scope="row" colspan="7" class="px-4 py-2.5 text-right font-medium text-badan">Subtotal Produk</th>
                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-tinta">Rp {{ number_format((int) ($order->subtotal ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th scope="row" colspan="7" class="px-4 py-2.5 text-right font-medium text-badan">Ongkos Kirim</th>
                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-tinta">Rp {{ number_format((int) ($order->ongkos_kirim ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th scope="row" colspan="7" class="px-4 py-2.5 text-right font-medium text-badan">Biaya Admin Midtrans</th>
                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-tinta">Rp {{ number_format((int) ($order->biaya_admin_midtrans ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr class="bg-shibori-muda">
                        <th scope="row" colspan="7" class="px-4 py-3 text-right font-semibold text-tinta">Total Bayar</th>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-serif text-lg font-semibold tabular-nums text-shibori">Rp {{ number_format((int) ($order->total_bayar ?? 0), 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @endif
    </section>

    {{-- 4. Riwayat Perubahan Status (Audit Trail) --}}
    <section aria-labelledby="heading-audit-trail" class="border border-garis bg-white p-5 sm:p-6">
        <h2 id="heading-audit-trail" class="font-serif text-xl font-semibold text-tinta">Riwayat Status Pesanan</h2>
        <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>

        @if ($order->statusLogs->isEmpty())
        <p class="mt-5 text-sm text-badan">Belum ada riwayat perubahan status.</p>
        @else
        <div class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Waktu</th>
                        <th scope="col" class="px-4 py-3">Status Lama</th>
                        <th scope="col" class="px-4 py-3">Status Baru</th>
                        <th scope="col" class="px-4 py-3">Diubah Oleh</th>
                        <th scope="col" class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($order->statusLogs as $log)
                    <tr class="hover:bg-kanvas">
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums text-badan">{{ $log->created_at?->format('d M Y H:i') }} WIB</td>
                        <td class="whitespace-nowrap px-4 py-3 text-badan">{{ $log->status_lama ? ($orderStatusLabels[$log->status_lama] ?? $log->status_lama) : '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="border border-shibori/40 bg-shibori-muda px-2 py-0.5 text-xs font-semibold text-shibori">{{ $orderStatusLabels[$log->status_baru] ?? $log->status_baru }}</span>
                        </td>
                        <td class="px-4 py-3 text-tinta">
                            {{ $log->changedBy?->name ?? 'Sistem' }}
                            @if ($log->changedBy?->role)
                            <span class="text-xs text-badan">({{ $log->changedBy->role }})</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-badan">{{ $log->keterangan ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>
</div>
@endsection
