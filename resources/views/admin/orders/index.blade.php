@extends('admin.layouts.app')

@section('title', 'Kelola Pesanan Pre-Order')

@section('content')
@php
    $statusMeta = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'badge' => 'border-amber-400 bg-amber-50 text-amber-900'],
        'diproduksi' => ['label' => 'Sedang Diproduksi', 'badge' => 'border-shibori bg-shibori text-white'],
        'siap_diambil' => ['label' => 'Siap Diambil (OTS)', 'badge' => 'border-emerald-400 bg-emerald-50 text-emerald-900'],
        'dikirim' => ['label' => 'Dikirim', 'badge' => 'border-sky-400 bg-sky-50 text-sky-900'],
        'selesai' => ['label' => 'Selesai', 'badge' => 'border-garis bg-kanvas text-badan'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'badge' => 'border-red-400 bg-red-50 text-red-800'],
    ];

    $paymentMeta = [
        'pending' => ['label' => 'Menunggu', 'class' => 'text-amber-800'],
        'settlement' => ['label' => 'Lunas', 'class' => 'font-semibold text-emerald-800'],
        'expire' => ['label' => 'Kedaluwarsa', 'class' => 'text-red-700'],
        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'text-red-700'],
        'cancel' => ['label' => 'Dibatalkan', 'class' => 'text-red-700'],
        'deny' => ['label' => 'Ditolak', 'class' => 'text-red-700'],
    ];

    $totalSemua = $statusCounts->sum();
@endphp

@push('head')
<style>
    .order-ref-box {
        margin-bottom: 16px;
        border: 1px solid #dbe3ef;
        border-radius: 10px;
        background: #f8fafc;
        overflow: hidden;
        font-size: 12.5px;
        color: #334155;
    }
    .order-ref-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 16px;
        cursor: pointer;
        list-style: none;
        font-weight: 600;
        color: #0f172a;
        background: #f1f5f9;
        user-select: none;
    }
    .order-ref-summary::-webkit-details-marker {
        display: none;
    }
    .order-ref-meta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
        white-space: nowrap;
    }
    .order-ref-hint {
        font-size: 11.5px;
        font-weight: 500;
        color: #64748b;
    }
    .order-ref-chevron {
        transition: transform 0.2s ease;
        color: #475569;
    }
    .order-ref-box[open] .order-ref-chevron {
        transform: rotate(180deg);
    }
    .order-ref-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        padding: 14px 16px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
    }
    @media (max-width: 768px) {
        .order-ref-grid {
            grid-template-columns: 1fr;
        }
    }
    .order-ref-card {
        min-width: 0;
        border-radius: 8px;
        padding: 12px 14px;
        border: 1px solid #e2e8f0;
        border-left-width: 4px;
    }
    .order-ref-card--pay {
        border-left-color: #2563eb;
        background: #eff6ff;
    }
    .order-ref-card--flow {
        border-left-color: #d97706;
        background: #fffbeb;
    }
    .order-ref-title {
        margin: 0 0 8px;
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .order-ref-list {
        margin: 0;
        padding: 0;
        list-style: none;
        display: grid;
        gap: 7px;
    }
    .order-ref-item {
        display: flex;
        align-items: baseline;
        gap: 8px;
        line-height: 1.45;
    }
    .order-ref-pill {
        flex-shrink: 0;
        display: inline-block;
        padding: 1px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(15, 23, 42, 0.14);
        color: #0f172a;
    }
</style>
@endpush

<div class="mx-auto max-w-6xl space-y-6 font-sans text-tinta">
    {{-- Header Halaman --}}
    <div class="border-b border-garis pb-5">
        <h1 class="font-serif text-3xl font-semibold tracking-tight text-tinta">Operasional Pesanan Pre-Order</h1>
        <p class="mt-1.5 text-sm text-badan">Pantau pembayaran masuk, progres produksi, pengiriman ekspedisi, dan pengambilan booth OTS.</p>
    </div>

    @if (session('success'))
        <div role="status" class="border border-emerald-400 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="border border-red-400 bg-red-50 px-4 py-3 text-sm text-red-900">
            {{ session('error') }}
        </div>
    @endif

    {{-- Tab Ringkasan Status --}}
    <nav aria-label="Filter status pesanan" class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.orders.index', request()->except(['status', 'page'])) }}"
           @if (request('status', '') === '') aria-current="page" @endif
           class="inline-flex min-h-11 items-center border px-3.5 text-xs font-semibold transition-colors {{ request('status', '') === '' ? 'border-shibori bg-shibori text-white' : 'border-garis bg-white text-tinta hover:bg-shibori-muda' }}">
            Semua ({{ $totalSemua }})
        </a>

        @foreach ($statusMeta as $key => $meta)
            <a href="{{ route('admin.orders.index', array_merge(request()->except(['status', 'page']), ['status' => $key])) }}"
               @if (request('status') === $key) aria-current="page" @endif
               class="inline-flex min-h-11 items-center border px-3.5 text-xs font-semibold transition-colors {{ request('status') === $key ? 'border-shibori bg-shibori text-white' : 'border-garis bg-white text-tinta hover:bg-shibori-muda' }}">
                {{ $meta['label'] }} ({{ $statusCounts[$key] ?? 0 }})
            </a>
        @endforeach
    </nav>

    {{-- Kartu Tabel Pesanan --}}
    <div class="border border-garis bg-white">

    <details class="order-ref-box">
    <summary class="order-ref-summary">
        <span>Referensi Arti Status Pesanan</span>
        <span class="order-ref-meta">
            <span class="order-ref-hint">Klik untuk buka</span>
            <span class="order-ref-chevron">▾</span>
        </span>
    </summary>

    <div class="order-ref-grid">
        <div class="order-ref-card order-ref-card--pay">
            <p class="order-ref-title">Status Pembayaran</p>
            <ul class="order-ref-list">
                <li class="order-ref-item">
                    <span class="order-ref-pill">Menunggu</span>
                    <span>Pembeli belum menyelesaikan pembayaran.</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Lunas</span>
                    <span>Pembayaran sudah masuk dan terkonfirmasi.</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Kedaluwarsa</span>
                    <span>Batas waktu bayar habis sebelum dibayar.</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Dibatalkan</span>
                    <span>Transaksi dibatalkan dan tidak diproses.</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Ditolak</span>
                    <span>Pembayaran gagal atau ditolak sistem bayar.</span>
                </li>
            </ul>
        </div>

        <div class="order-ref-card order-ref-card--flow">
            <p class="order-ref-title">Status Pesanan</p>
            <ul class="order-ref-list">
                <li class="order-ref-item">
                    <span class="order-ref-pill">Menunggu Pembayaran</span>
                    <span>Menunggu pembeli bayar, Qty barang kembali jika batal.</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Sedang Diproduksi</span>
                    <span>Pesanan lunas dan sedang dibuat/disiapkan.</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Siap Diambil</span>
                    <span>Barang sudah siap diambil di booth (khusus OTS).</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Dikirim</span>
                    <span>Paket sudah diserahkan ke kurir (khusus Ekspedisi).</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Selesai</span>
                    <span>Barang sudah diterima pembeli dan proses tuntas.</span>
                </li>
                <li class="order-ref-item">
                    <span class="order-ref-pill">Dibatalkan</span>
                    <span>Pesanan tidak dilanjutkan (sudah batal).</span>
                </li>
            </ul>
        </div>
    </div>
</details>

        <div class="border-b border-garis px-6 py-4">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-center gap-2.5">
                @if (request()->filled('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                <label for="search-pesanan" class="sr-only">Cari kode pesanan, nama, email, atau resi</label>
                <input type="text"
                       id="search-pesanan"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari kode pesanan, nama, email, atau resi..."
                       class="min-h-11 w-64 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">

                <label for="filter-metode" class="sr-only">Filter metode pemenuhan</label>
                <select id="filter-metode"
                        name="metode"
                        class="min-h-11 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                    <option value="">Semua Metode</option>
                    <option value="ekspedisi" {{ request('metode') === 'ekspedisi' ? 'selected' : '' }}>Ekspedisi</option>
                    <option value="ots_event" {{ request('metode') === 'ots_event' ? 'selected' : '' }}>Ambil Booth OTS</option>
                </select>

                <label for="filter-event" class="sr-only">Filter event</label>
                <select id="filter-event"
                        name="event_id"
                        class="min-h-11 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                    <option value="">Semua Event</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" {{ (string) request('event_id') === (string) $event->id ? 'selected' : '' }}>
                            {{ $event->nama_event }}
                        </option>
                    @endforeach
                </select>

                <button type="submit"
                        class="inline-flex min-h-11 items-center bg-shibori px-4 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
                    Filter
                </button>

                @if (request()->hasAny(['search', 'status', 'metode', 'event_id']))
                    <a href="{{ route('admin.orders.index') }}"
                       class="inline-flex min-h-11 items-center px-2 text-xs font-medium text-badan underline underline-offset-4 hover:text-tinta">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-6 py-3.5">Kode Pesanan</th>
                        <th scope="col" class="px-4 py-3.5">Pelanggan</th>
                        <th scope="col" class="px-4 py-3.5">Item PO</th>
                        <th scope="col" class="px-4 py-3.5">Metode / Resi</th>
                        <th scope="col" class="px-4 py-3.5">Total &amp; Status Bayar</th>
                        <th scope="col" class="px-4 py-3.5">Status Pesanan</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @forelse ($orders as $order)
                        @php
                            $isExpired = in_array($order->payment_status, ['expire', 'expired'], true);
                            $badge = $isExpired
                                ? ['label' => 'Kedaluwarsa', 'badge' => 'border-red-400 bg-red-50 text-red-800']
                                : ($statusMeta[$order->order_status] ?? ['label' => $order->order_status, 'badge' => 'border-garis bg-kanvas text-badan']);
                            $pay = $paymentMeta[$order->payment_status] ?? ['label' => ucfirst((string) $order->payment_status), 'class' => 'text-badan'];
                            $totalQty = $order->items->sum('qty');
                        @endphp
                        <tr class="transition-colors hover:bg-kanvas">
                            <td class="whitespace-nowrap px-6 py-3.5">
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="font-mono text-xs font-semibold tabular-nums text-shibori underline underline-offset-4 hover:text-shibori-tua">
                                    {{ $order->kode_pesanan }}
                                </a>
                                <div class="mt-0.5 text-xs tabular-nums text-badan">
                                    {{ $order->created_at?->format('d M Y, H:i') }} WIB
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="font-medium text-tinta">
                                    {{ $order->snapshot_nama_penerima ?? $order->user?->name ?? '-' }}
                                </div>
                                <div class="text-xs text-badan">
                                    {{ $order->user?->email ?? '-' }}
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="text-xs font-semibold tabular-nums text-tinta">
                                    {{ $order->items->count() }} varian ({{ $totalQty }} pcs)
                                </div>
                                @if ($order->event)
                                    <div class="mt-0.5 text-[11px] text-badan">
                                        Event: {{ $order->event->nama_event }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 text-xs">
                                @if ($order->metode_pemenuhan === 'ots_event')
                                    <span class="inline-block border border-shibori/40 bg-shibori-muda px-2 py-0.5 font-semibold text-shibori">
                                        Ambil Booth OTS
                                    </span>
                                @else
                                    <span class="inline-block border border-garis bg-kanvas px-2 py-0.5 font-semibold text-tinta">
                                        Ekspedisi ({{ $order->kurir ?? '-' }})
                                    </span>
                                    <div class="mt-1 font-mono text-[11px] tabular-nums text-badan">
                                        {{ $order->nomor_resi ? 'Resi: ' . $order->nomor_resi : 'Belum ada resi' }}
                                    </div>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="font-semibold tabular-nums text-tinta">
                                    Rp {{ number_format($order->total_bayar, 0, ',', '.') }}
                                </div>
                                <div class="mt-0.5 text-xs {{ $pay['class'] }}">
                                    {{ $pay['label'] }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-block border px-2.5 py-0.5 text-xs font-semibold {{ $badge['badge'] }}">
                                    {{ $badge['label'] }}
                                </span>
                                @if (!$isExpired && $order->order_status === 'diproduksi' && $order->estimasi_selesai)
                                    <div class="mt-1 text-[11px] tabular-nums text-badan">
                                        Est. produksi: {{ $order->estimasi_selesai->format('d M Y') }}
                                    </div>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-3.5 text-right">
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="inline-flex min-h-10 items-center border border-garis bg-white px-3.5 text-xs font-semibold text-tinta transition-colors hover:border-shibori hover:bg-shibori-muda">
                                    Detail &amp; Kelola
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-badan">
                                Tidak ada pesanan yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="border-t border-garis px-6 py-4">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
