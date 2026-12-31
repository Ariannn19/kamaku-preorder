@extends('owner.layouts.app')

@section('title', 'Laporan Bisnis & Produksi')

@section('content')
@php
$inputClass = 'mt-1.5 min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori';
$reportRoute = $reportRoute ?? 'owner.reports';
$exportRoute = $exportRoute ?? 'owner.reports.export';
$orderShowRoute = $orderShowRoute ?? 'owner.orders.show';
$allowedTabs = $allowedTabs ?? ['sales', 'production', 'fulfillment'];
@endphp

<div class="space-y-8">
    <div class="border-b border-garis pb-5">
        <h1 class="font-serif text-3xl font-semibold text-tinta">Laporan Bisnis, Produksi &amp; Pemenuhan</h1>
        <p class="mt-1.5 text-sm text-badan">Saring data transaksi penjualan, rekap kebutuhan produksi per varian, serta status pengiriman dan pengambilan OTS.</p>
    </div>

    {{-- Navigasi Tab Laporan --}}
    <nav aria-label="Kategori laporan" class="flex flex-wrap border-b border-garis">
        @if (in_array('sales', $allowedTabs, true))
        <a href="{{ route($reportRoute, array_merge(request()->except('page'), ['tab' => 'sales'])) }}"
            @if ($tab==='sales' ) aria-current="page" @endif
            class="flex min-h-11 items-center border-b-2 px-4 py-2.5 text-sm transition-colors {{ $tab === 'sales' ? 'border-shibori bg-shibori-muda font-semibold text-shibori' : 'border-transparent font-medium text-badan hover:text-tinta' }}">
            1. Penjualan &amp; Omzet
        </a>
        @endif
        @if (in_array('production', $allowedTabs, true))
        <a href="{{ route($reportRoute, array_merge(request()->except('page'), ['tab' => 'production'])) }}"
            @if ($tab==='production' ) aria-current="page" @endif
            class="flex min-h-11 items-center border-b-2 px-4 py-2.5 text-sm transition-colors {{ $tab === 'production' ? 'border-shibori bg-shibori-muda font-semibold text-shibori' : 'border-transparent font-medium text-badan hover:text-tinta' }}">
            2. Rekap Produksi
        </a>
        @endif
        @if (in_array('fulfillment', $allowedTabs, true))
        <a href="{{ route($reportRoute, array_merge(request()->except('page'), ['tab' => 'fulfillment'])) }}"
            @if ($tab==='fulfillment' ) aria-current="page" @endif
            class="flex min-h-11 items-center border-b-2 px-4 py-2.5 text-sm transition-colors {{ $tab === 'fulfillment' ? 'border-shibori bg-shibori-muda font-semibold text-shibori' : 'border-transparent font-medium text-badan hover:text-tinta' }}">
            3. Pemenuhan (Ekspedisi &amp; OTS)
        </a>
        @endif
    </nav>

    {{-- Form Multi-Filter --}}
    <section aria-labelledby="heading-filter-laporan" class="border border-garis bg-white p-5 sm:p-6">
        <h2 id="heading-filter-laporan" class="font-serif text-lg font-semibold text-tinta">Filter Data Laporan</h2>
        <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>

        <form method="GET" action="{{ route($reportRoute) }}" class="mt-5 space-y-5">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="q" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
                        Kata Kunci (Kode / Penerima / Resi / Customer)
                    </label>
                    <input type="text" id="q" name="q" value="{{ request('q') }}" placeholder="Contoh: KMK-2026 atau nama customer" class="{{ $inputClass }}">
                </div>

                <div>
                    <label for="event_id" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Event</label>
                    <select id="event_id" name="event_id" class="{{ $inputClass }}">
                        <option value="">Semua Event &amp; PO General</option>
                        <option value="non_event" @selected(request('event_id')==='non_event' )>PO General (Non-Event)</option>
                        @foreach ($events as $event)
                        <option value="{{ $event->id }}" @selected((string) request('event_id')===(string) $event->id)>
                            {{ \App\Services\ReportQueryService::formatEventLabel($event) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category_id" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Kategori Produk</label>
                    <select id="category_id" name="category_id" class="{{ $inputClass }}">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category_id')===(string) $category->id)>
                            {{ $category->nama_kategori }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="metode_pemenuhan" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Metode Pemenuhan</label>
                    <select id="metode_pemenuhan" name="metode_pemenuhan" class="{{ $inputClass }}">
                        <option value="">Semua Metode</option>
                        @foreach ($fulfillmentMethods as $method)
                        <option value="{{ $method }}" @selected(request('metode_pemenuhan')===$method)>
                            {{ $fulfillmentMethodLabels[$method] ?? $method }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="payment_status" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Status Pembayaran</label>
                    <select id="payment_status" name="payment_status" class="{{ $inputClass }}">
                        <option value="">Semua Status Pembayaran</option>
                        @foreach ($paymentStatuses as $status)
                        <option value="{{ $status }}" @selected(request('payment_status')===$status)>
                            {{ $paymentStatusLabels[$status] ?? $status }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="order_status" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Status Pesanan</label>
                    <select id="order_status" name="order_status" class="{{ $inputClass }}">
                        <option value="">Semua Status Pesanan</option>
                        @foreach ($orderStatuses as $status)
                        <option value="{{ $status }}" @selected(request('order_status')===$status)>
                            {{ $orderStatusLabels[$status] ?? $status }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_by" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Acuan Tanggal</label>
                    <select id="date_by" name="date_by" class="{{ $inputClass }}">
                        <option value="created_at" @selected(request('date_by', 'created_at' )==='created_at' )>Tanggal Pesan</option>
                        <option value="paid_at" @selected(request('date_by')==='paid_at' )>Tanggal Bayar</option>
                    </select>
                </div>

                <div>
                    <label for="date_from" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Dari Tanggal</label>
                    <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}" class="{{ $inputClass }}">
                </div>

                <div>
                    <label for="date_to" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Sampai Tanggal</label>
                    <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}" class="{{ $inputClass }}">
                </div>

                <div class="flex items-end sm:col-span-2">
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm text-tinta">
                        <input type="checkbox" name="exclude_cancelled" value="1" @checked(request()->boolean('exclude_cancelled'))>
                        <span>Sembunyikan pesanan dibatalkan</span>
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-garis pt-4">
                <button type="submit" class="inline-flex min-h-11 items-center bg-shibori px-5 text-sm font-semibold text-white hover:bg-shibori-tua">
                    Terapkan Filter
                </button>
                <a href="{{ route($reportRoute, ['tab' => $tab]) }}"
                    class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-sm font-medium text-tinta hover:bg-shibori-muda">
                    Reset Filter
                </a>
                <a href="{{ route($exportRoute, array_merge(request()->except('page'), ['tab' => $tab])) }}"
                    class="inline-flex min-h-11 items-center border border-shibori bg-white px-4 text-sm font-semibold text-shibori hover:bg-shibori-muda">
                    Ekspor Excel (.xlsx)
                </a>
            </div>
        </form>
    </section>

    {{-- TAB 1: PENJUALAN & OMZET --}}
    @if ($tab === 'sales')
    <section aria-labelledby="heading-sales-summary" class="space-y-4">
        <h2 id="heading-sales-summary" class="font-serif text-xl font-semibold text-tinta">Ringkasan Penjualan (Sesuai Filter)</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="border border-garis bg-white p-4">
                <p class="text-xs uppercase tracking-wider text-badan">Total Pesanan</p>
                <p class="mt-1.5 font-serif text-2xl font-semibold tabular-nums text-tinta">{{ $salesSummary['total_orders'] ?? 0 }}</p>
            </div>
            <div class="border border-garis bg-white p-4">
                <p class="text-xs uppercase tracking-wider text-badan">Penjualan Produk</p>
                <p class="mt-1.5 font-serif text-2xl font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($salesSummary['penjualan_produk'] ?? 0), 0, ',', '.') }}</p>
            </div>
            <div class="border border-garis bg-white p-4">
                <p class="text-xs uppercase tracking-wider text-badan">Total Ongkos Kirim</p>
                <p class="mt-1.5 font-serif text-2xl font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($salesSummary['total_ongkir'] ?? 0), 0, ',', '.') }}</p>
            </div>
            <div class="border border-garis bg-white p-4">
                <p class="text-xs uppercase tracking-wider text-badan">Biaya Admin Midtrans</p>
                <p class="mt-1.5 font-serif text-2xl font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($salesSummary['total_biaya_admin'] ?? 0), 0, ',', '.') }}</p>
            </div>
            <div class="border border-shibori bg-shibori-muda p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-shibori">Total Pembayaran</p>
                <p class="mt-1.5 font-serif text-2xl font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($salesSummary['total_pembayaran'] ?? 0), 0, ',', '.') }}</p>
            </div>
        </div>
    </section>

    <section aria-labelledby="heading-sales-table" class="border border-garis bg-white p-5 sm:p-6">
        <div class="border-b border-garis pb-4">
            <h2 id="heading-sales-table" class="font-serif text-xl font-semibold text-tinta">Daftar Transaksi Penjualan</h2>
            <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
        </div>

        @if ($salesOrders->isEmpty())
        <p class="mt-5 text-sm text-badan">Tidak ada transaksi yang sesuai filter.</p>
        @else
        <div class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kode Pesanan</th>
                        <th scope="col" class="px-4 py-3">Tanggal</th>
                        <th scope="col" class="px-4 py-3">Customer</th>
                        <th scope="col" class="px-4 py-3">Event</th>
                        <th scope="col" class="px-4 py-3">Metode</th>
                        <th scope="col" class="px-4 py-3">Pembayaran</th>
                        <th scope="col" class="px-4 py-3">Status Pesanan</th>
                        <th scope="col" class="px-4 py-3 text-right">Produk</th>
                        <th scope="col" class="px-4 py-3 text-right">Ongkir</th>
                        <th scope="col" class="px-4 py-3 text-right">Biaya Admin</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Bayar</th>
                        <th scope="col" class="px-4 py-3 text-right">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($salesOrders as $order)
                    <tr class="hover:bg-kanvas">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold tabular-nums text-tinta">{{ $order->kode_pesanan }}</td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums text-badan">
                            <div>{{ $order->created_at?->format('d M Y H:i') }}</div>
                            @if ($order->paid_at)
                            <div class="text-xs text-badan">Bayar: {{ \Carbon\Carbon::parse($order->paid_at)->format('d M Y H:i') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-medium text-tinta">{{ $order->user?->name ?? $order->snapshot_nama_penerima ?? '-' }}</td>
                        <td class="px-4 py-3 text-badan">{{ \App\Services\ReportQueryService::formatEventLabel($order->event) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-badan">{{ $fulfillmentMethodLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="border border-garis bg-kanvas px-2 py-0.5 text-xs font-medium text-tinta">{{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }}</span>
                            @if ($order->metode_pembayaran)
                            <div class="mt-0.5 text-xs text-badan">{{ \App\Services\ReportQueryService::formatPaymentMethod($order->metode_pembayaran) }}</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="border border-shibori/40 bg-shibori-muda px-2 py-0.5 text-xs font-medium text-shibori">{{ $orderStatusLabels[$order->order_status] ?? $order->order_status }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($order->subtotal ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($order->ongkos_kirim ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">Rp {{ number_format((int) ($order->biaya_admin_midtrans ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($order->total_bayar ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route($orderShowRoute, $order) }}" class="font-medium text-shibori underline underline-offset-4 hover:text-shibori-tua">Lihat Detail</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $salesOrders->links() }}</div>
        @endif
    </section>
    @endif

    {{-- TAB 2: REKAP PRODUKSI --}}
    @if ($tab === 'production')
    <section aria-labelledby="heading-production-table" class="border border-garis bg-white p-5 sm:p-6">
        <div class="border-b border-garis pb-4">
            <h2 id="heading-production-table" class="font-serif text-xl font-semibold text-tinta">Rekap Produksi per Produk &amp; Varian</h2>
            <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
        </div>

        @if ($productionRows->isEmpty())
        <p class="mt-5 text-sm text-badan">Tidak ada data item produksi yang sesuai filter.</p>
        @else
        <div class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Nama Produk</th>
                        <th scope="col" class="px-4 py-3">Varian</th>
                        <th scope="col" class="px-4 py-3">Spesifikasi</th>
                        <th scope="col" class="px-4 py-3 text-right">Jumlah Pesanan</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Qty</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Berat (g)</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Nilai Produk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($productionRows as $row)
                    <tr class="hover:bg-kanvas">
                        <td class="px-4 py-3 font-medium text-tinta">{{ $row->snapshot_nama_produk ?? '-' }}</td>
                        <td class="px-4 py-3 text-badan">{{ $row->snapshot_varian ?? '-' }}</td>
                        <td class="px-4 py-3 text-badan">{{ $row->snapshot_spesifikasi ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ $row->total_orders }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-shibori">{{ $row->total_qty }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ number_format((int) ($row->total_berat_gram ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-tinta">Rp {{ number_format((int) ($row->total_subtotal ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>
    @endif

    {{-- TAB 3: PEMENUHAN (EKSPEDISI & OTS) --}}
    @if ($tab === 'fulfillment')
    <section aria-labelledby="heading-fulfillment-table" class="border border-garis bg-white p-5 sm:p-6">
        <div class="border-b border-garis pb-4">
            <h2 id="heading-fulfillment-table" class="font-serif text-xl font-semibold text-tinta">Status Pemenuhan (Ekspedisi &amp; Pengambilan OTS)</h2>
            <span aria-hidden="true" class="mt-2 block h-0.5 w-10 bg-shibori"></span>
        </div>

        @if ($fulfillmentOrders->isEmpty())
        <p class="mt-5 text-sm text-badan">Tidak ada data pemenuhan yang sesuai filter.</p>
        @else
        <div class="mt-5 overflow-x-auto border border-garis">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kode Pesanan</th>
                        <th scope="col" class="px-4 py-3">Penerima</th>
                        <th scope="col" class="px-4 py-3">Event / Lokasi Booth</th>
                        <th scope="col" class="px-4 py-3">Metode</th>
                        <th scope="col" class="px-4 py-3">Kurir</th>
                        <th scope="col" class="px-4 py-3 text-right">Berat (g)</th>
                        <th scope="col" class="px-4 py-3">Nomor Resi</th>
                        <th scope="col" class="px-4 py-3">Status Pesanan</th>
                        <th scope="col" class="px-4 py-3">Estimasi Selesai</th>
                        <th scope="col" class="px-4 py-3 text-right">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @foreach ($fulfillmentOrders as $order)
                    <tr class="hover:bg-kanvas">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold tabular-nums text-tinta">{{ $order->kode_pesanan }}</td>
                        <td class="px-4 py-3 font-medium text-tinta">{{ $order->snapshot_nama_penerima ?? $order->user?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-badan">{{ \App\Services\ReportQueryService::formatEventLabel($order->event, true) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-badan">{{ $fulfillmentMethodLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-badan">{{ trim(($order->kurir ? strtoupper($order->kurir) : '') . ' ' . ($order->layanan_kurir ?? '')) ?: '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-badan">{{ number_format((int) ($order->total_berat_gram ?? 0), 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs tabular-nums text-tinta">{{ $order->nomor_resi ?: '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="border border-shibori/40 bg-shibori-muda px-2 py-0.5 text-xs font-medium text-shibori">{{ $orderStatusLabels[$order->order_status] ?? $order->order_status }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums text-badan">{{ $order->estimasi_selesai?->format('d M Y') ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route($orderShowRoute, $order) }}" class="font-medium text-shibori underline underline-offset-4 hover:text-shibori-tua">Lihat Detail</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $fulfillmentOrders->links() }}</div>
        @endif
    </section>
    @endif
</div>
@endsection
