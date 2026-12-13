@extends('admin.layouts.app')

@section('title', 'Kelola Pesanan Pre-Order')

@section('content')
@php
    $statusMeta = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'badge' => 'border-amber-300 bg-amber-50 text-amber-800'],
        'diproduksi' => ['label' => 'Sedang Diproduksi', 'badge' => 'border-neutral-900 bg-neutral-900 text-white'],
        'siap_diambil' => ['label' => 'Siap Diambil (OTS)', 'badge' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
        'dikirim' => ['label' => 'Dikirim', 'badge' => 'border-sky-300 bg-sky-50 text-sky-800'],
        'selesai' => ['label' => 'Selesai', 'badge' => 'border-gray-300 bg-gray-100 text-gray-700'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'badge' => 'border-red-300 bg-red-50 text-red-700'],
    ];

    $paymentMeta = [
        'pending' => ['label' => 'Pending', 'class' => 'text-amber-700'],
        'settlement' => ['label' => 'Lunas', 'class' => 'text-emerald-700 font-semibold'],
        'paid' => ['label' => 'Lunas', 'class' => 'text-emerald-700 font-semibold'],
        'expire' => ['label' => 'Kedaluwarsa', 'class' => 'text-red-600'],
        'cancel' => ['label' => 'Dibatalkan', 'class' => 'text-red-600'],
    ];

    $totalSemua = $statusCounts->sum();
@endphp

<div class="max-w-6xl mx-auto p-6 text-neutral-900 font-sans space-y-6">
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Operasional Pesanan Pre-Order</h1>
            <p class="text-sm text-gray-500 mt-0.5">Pantau pembayaran masuk, progres produksi, pengiriman ekspedisi, dan pengambilan booth OTS.</p>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="border border-emerald-300 bg-emerald-50 px-4 py-3 rounded-lg text-sm text-emerald-900">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="border border-red-300 bg-red-50 px-4 py-3 rounded-lg text-sm text-red-900">
            {{ session('error') }}
        </div>
    @endif

    {{-- Tab Ringkasan Status --}}
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.orders.index', request()->except(['status', 'page'])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-medium border transition {{ request('status', '') === '' ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100' }}">
            Semua ({{ $totalSemua }})
        </a>

        @foreach ($statusMeta as $key => $meta)
            <a href="{{ route('admin.orders.index', array_merge(request()->except(['status', 'page']), ['status' => $key])) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-medium border transition {{ request('status') === $key ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100' }}">
                {{ $meta['label'] }} ({{ $statusCounts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    {{-- Kartu Tabel Pesanan --}}
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-center gap-2.5">
                @if (request()->filled('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari kode pesanan, nama, email, atau resi..."
                       class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm w-64 focus:outline-none focus:border-neutral-900">

                <select name="metode" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm bg-white focus:outline-none focus:border-neutral-900">
                    <option value="">Semua Metode</option>
                    <option value="ekspedisi" {{ request('metode') === 'ekspedisi' ? 'selected' : '' }}>Ekspedisi</option>
                    <option value="ots_event" {{ request('metode') === 'ots_event' ? 'selected' : '' }}>Ambil Booth OTS</option>
                </select>

                <select name="event_id" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm bg-white focus:outline-none focus:border-neutral-900">
                    <option value="">Semua Event</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" {{ (string) request('event_id') === (string) $event->id ? 'selected' : '' }}>
                            {{ $event->nama_event }}
                        </option>
                    @endforeach
                </select>

                <button type="submit"
                        class="bg-neutral-900 hover:bg-neutral-800 text-white text-sm font-medium px-4 py-1.5 rounded-lg transition">
                    Filter
                </button>

                @if (request()->hasAny(['search', 'status', 'metode', 'event_id']))
                    <a href="{{ route('admin.orders.index') }}" class="text-xs text-gray-500 hover:underline px-1">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50/70 text-xs font-medium text-gray-500">
                        <th class="py-3.5 px-6">Kode Pesanan</th>
                        <th class="py-3.5 px-4">Pelanggan</th>
                        <th class="py-3.5 px-4">Item PO</th>
                        <th class="py-3.5 px-4">Metode / Resi</th>
                        <th class="py-3.5 px-4">Total &amp; Bayar</th>
                        <th class="py-3.5 px-4">Status Pesanan</th>
                        <th class="py-3.5 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    @forelse ($orders as $order)
                        @php
                            $badge = $statusMeta[$order->order_status] ?? ['label' => $order->order_status, 'badge' => 'border-gray-300 bg-gray-100 text-gray-700'];
                            $pay = $paymentMeta[$order->payment_status] ?? ['label' => ucfirst((string) $order->payment_status), 'class' => 'text-gray-600'];
                            $totalQty = $order->items->sum('qty');
                        @endphp
                        <tr class="hover:bg-gray-50/60 transition">
                            <td class="py-3.5 px-6 whitespace-nowrap">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs font-semibold text-neutral-900 hover:underline">
                                    {{ $order->kode_pesanan }}
                                </a>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    {{ $order->created_at?->format('d M Y, H:i') }} WIB
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="font-medium text-neutral-900">
                                    {{ $order->snapshot_nama_penerima ?? $order->user?->name ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $order->user?->email ?? '-' }}
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="text-xs font-medium text-neutral-900">
                                    {{ $order->items->count() }} varian ({{ $totalQty }} pcs)
                                </div>
                                @if ($order->event)
                                    <div class="text-[11px] text-gray-500 mt-0.5">
                                        Event: {{ $order->event->nama_event }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-xs">
                                @if ($order->metode_pemenuhan === 'ots_event')
                                    <span class="inline-block px-2 py-0.5 rounded border border-gray-300 bg-gray-50 font-medium text-neutral-800">
                                        Ambil Booth OTS
                                    </span>
                                @else
                                    <div class="font-medium text-neutral-900">Ekspedisi ({{ $order->kurir ?? '-' }})</div>
                                    <div class="font-mono text-[11px] text-gray-500 mt-0.5">
                                        {{ $order->nomor_resi ? 'Resi: ' . $order->nomor_resi : 'Belum ada resi' }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-semibold text-neutral-900">
                                    Rp {{ number_format($order->total_bayar, 0, ',', '.') }}
                                </div>
                                <div class="text-xs {{ $pay['class'] }} mt-0.5">
                                    {{ $pay['label'] }}
                                </div>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded border {{ $badge['badge'] }}">
                                    {{ $badge['label'] }}
                                </span>
                                @if ($order->estimasi_selesai)
                                    <div class="text-[11px] text-gray-500 mt-1">
                                        Est. selesai: {{ $order->estimasi_selesai->format('d M Y') }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="inline-flex items-center px-3 py-1.5 text-xs font-medium border border-gray-300 rounded-md hover:bg-gray-100">
                                    Detail &amp; Kelola
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-6 text-center text-sm text-gray-500">
                                Tidak ada pesanan yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection