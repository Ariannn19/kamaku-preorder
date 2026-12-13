@extends('admin.layouts.app')

@section('title', 'Detail Pesanan ' . $order->kode_pesanan)

@section('content')
@php
    $statusLabels = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'badge' => 'border-amber-300 bg-amber-50 text-amber-800'],
        'diproduksi' => ['label' => 'Sedang Diproduksi', 'badge' => 'border-neutral-900 bg-neutral-900 text-white'],
        'siap_diambil' => ['label' => 'Siap Diambil di Booth OTS', 'badge' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
        'dikirim' => ['label' => 'Dalam Pengiriman (Dikirim)', 'badge' => 'border-sky-300 bg-sky-50 text-sky-800'],
        'selesai' => ['label' => 'Selesai', 'badge' => 'border-gray-300 bg-gray-100 text-gray-700'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'badge' => 'border-red-300 bg-red-50 text-red-700'],
    ];

    $currentBadge = $statusLabels[$order->order_status] ?? ['label' => $order->order_status, 'badge' => 'border-gray-300 bg-gray-100 text-gray-700'];
    $isTerminal = in_array($order->order_status, ['selesai', 'dibatalkan'], true);
@endphp

<div class="max-w-6xl mx-auto p-6 text-neutral-900 font-sans space-y-6">
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-2 text-xs text-gray-500">
                <a href="{{ route('admin.orders.index') }}" class="hover:text-neutral-900 hover:underline">&larr; Daftar Pesanan</a>
                <span>/</span>
                <span class="font-mono text-neutral-900">{{ $order->kode_pesanan }}</span>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight font-mono">{{ $order->kode_pesanan }}</h1>
                <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded border {{ $currentBadge['badge'] }}">
                    {{ $currentBadge['label'] }}
                </span>
            </div>
            <p class="text-xs text-gray-500 mt-1">
                Dipesan pada {{ $order->created_at?->format('d M Y, H:i') }} WIB &middot;
                Status Pembayaran: <strong class="uppercase text-neutral-900">{{ $order->payment_status }}</strong>
            </p>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="border border-emerald-300 bg-emerald-50 px-4 py-3 rounded-lg text-sm text-emerald-900">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="border border-red-300 bg-red-50 px-4 py-3 rounded-lg text-sm text-red-900">
            <p class="font-semibold">Periksa kembali pembaruan pesanan:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        {{-- Kolom Kiri: Item PO, Pengiriman, & Log Riwayat --}}
        <div class="space-y-6">
            {{-- Daftar Item Pre-Order --}}
            <section class="bg-white border border-gray-200 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-base font-semibold">Rincian Item Pre-Order</h2>
                </div>

                <div class="divide-y divide-gray-200">
                    @foreach ($order->items as $item)
                        <div class="px-6 py-4 flex items-center justify-between gap-4 text-sm">
                            <div>
                                <p class="font-semibold text-neutral-900">{{ $item->snapshot_nama_produk }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Warna: <span class="text-neutral-800">{{ $item->snapshot_warna }}</span> &middot;
                                    Ukuran: <span class="text-neutral-800">{{ $item->snapshot_ukuran }}</span> &middot;
                                    Harga: Rp {{ number_format($item->harga_satuan, 0, ',', '.') }} &times; {{ $item->qty }} pcs
                                </p>
                            </div>
                            <p class="font-semibold text-neutral-900 whitespace-nowrap">
                                Rp {{ number_format($item->subtotal_item, 0, ',', '.') }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="px-6 py-4 bg-gray-50/70 border-t border-gray-200 space-y-1.5 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal Produk</span>
                        <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Ongkos Kirim</span>
                        <span>Rp {{ number_format($order->ongkos_kirim, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-base text-neutral-900 pt-2 border-t border-gray-200">
                        <span>Total Bayar</span>
                        <span>Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</span>
                    </div>
                </div>
            </section>

            {{-- Informasi Pelanggan & Pemenuhan --}}
            <section class="bg-white border border-gray-200 rounded-xl p-6 space-y-4">
                <h2 class="text-base font-semibold border-b border-gray-200 pb-3">Informasi Pelanggan &amp; Pemenuhan</h2>

                <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs text-gray-500">Akun Pemesan</dt>
                        <dd class="font-medium text-neutral-900 mt-0.5">{{ $order->user?->name ?? '-' }}</dd>
                        <dd class="text-xs text-gray-500">{{ $order->user?->email ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs text-gray-500">Metode Pemenuhan</dt>
                        <dd class="font-medium text-neutral-900 mt-0.5">
                            {{ $order->metode_pemenuhan === 'ots_event' ? 'Ambil di Booth OTS Event' : 'Kirim via Ekspedisi' }}
                        </dd>
                        @if ($order->event)
                            <dd class="text-xs text-gray-500">Event: {{ $order->event->nama_event }}</dd>
                        @endif
                    </div>

                    @if ($order->metode_pemenuhan === 'ekspedisi')
                        <div>
                            <dt class="text-xs text-gray-500">Penerima</dt>
                            <dd class="font-medium text-neutral-900 mt-0.5">{{ $order->snapshot_nama_penerima ?? '-' }}</dd>
                            <dd class="text-xs text-gray-600">{{ $order->snapshot_no_telepon ?? '-' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs text-gray-500">Kurir &amp; Nomor Resi</dt>
                            <dd class="font-medium text-neutral-900 mt-0.5">{{ $order->kurir ?? '-' }}</dd>
                            <dd class="font-mono text-xs text-gray-700">
                                {{ $order->nomor_resi ?: 'Belum diinput' }}
                            </dd>
                        </div>

                        <div class="sm:col-span-2">
                            <dt class="text-xs text-gray-500">Alamat Pengiriman (Snapshot)</dt>
                            <dd class="text-sm text-neutral-800 mt-0.5 leading-relaxed">
                                {{ $order->snapshot_alamat_lengkap ?? '-' }}
                                @if ($order->snapshot_kode_pos)
                                    <span class="font-mono font-medium">({{ $order->snapshot_kode_pos }})</span>
                                @endif
                            </dd>
                        </div>
                    @else
                        <div class="sm:col-span-2 border border-gray-200 bg-gray-50 rounded-lg p-3.5 text-xs text-gray-700">
                            <p class="font-semibold text-neutral-900">Lokasi Booth OTS:</p>
                            <p class="mt-0.5">{{ $order->event?->lokasi_booth_ots ?? 'Booth Official KamaKu' }}</p>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Riwayat Perubahan Status (OrderStatusLog) --}}
            <section class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="text-base font-semibold border-b border-gray-200 pb-3">Riwayat Perubahan Status</h2>

                @if ($order->statusLogs->isEmpty())
                    <p class="text-xs text-gray-500 mt-4">Belum ada catatan perubahan status untuk pesanan ini.</p>
                @else
                    <ol class="mt-4 space-y-4 border-l-2 border-gray-200 pl-4">
                        @foreach ($order->statusLogs->sortByDesc('id') as $log)
                            <li class="relative text-sm">
                                <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-neutral-900"></span>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-semibold text-neutral-900">
                                        {{ $statusLabels[$log->status_baru]['label'] ?? ucfirst(str_replace('_', ' ', $log->status_baru)) }}
                                    </span>
                                    <span class="text-xs text-gray-500">
                                        {{ $log->created_at?->format('d M Y, H:i') }} WIB
                                    </span>
                                </div>
                                @if ($log->keterangan)
                                    <p class="text-xs text-gray-700 mt-0.5 leading-relaxed">{{ $log->keterangan }}</p>
                                @endif
                                <p class="text-[11px] text-gray-400 mt-0.5">
                                    Oleh: {{ $log->changedBy?->name ?? 'Sistem / Webhook Midtrans' }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        {{-- Kolom Kanan: Form Kelola Status Pesanan --}}
        <aside class="h-fit bg-white border border-gray-200 rounded-xl p-6">
            <h2 class="text-base font-semibold border-b border-gray-200 pb-3">Perbarui Status &amp; Pengiriman</h2>

            <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="order_status" class="block text-sm font-medium text-neutral-900">Status Pesanan</label>
                    <select id="order_status"
                            name="order_status"
                            class="mt-1.5 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:border-neutral-900"
                            {{ $isTerminal ? 'disabled' : '' }}>
                        @foreach ($allowedStatuses as $statusOption)
                            <option value="{{ $statusOption }}" {{ old('order_status', $order->order_status) === $statusOption ? 'selected' : '' }}>
                                {{ $statusLabels[$statusOption]['label'] ?? ucfirst(str_replace('_', ' ', $statusOption)) }}
                            </option>
                        @endforeach
                    </select>
                    @if ($isTerminal)
                        <input type="hidden" name="order_status" value="{{ $order->order_status }}">
                        <p class="text-xs text-gray-500 mt-1">Status akhir tidak dapat diubah kembali.</p>
                    @endif
                </div>

                @if ($order->metode_pemenuhan === 'ekspedisi')
                    <div>
                        <label for="kurir" class="block text-sm font-medium text-neutral-900">Kurir Ekspedisi</label>
                        <input id="kurir"
                               name="kurir"
                               type="text"
                               value="{{ old('kurir', $order->kurir) }}"
                               placeholder="Contoh: JNE Reguler"
                               class="mt-1.5 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
                    </div>

                    <div id="resi-field-wrapper">
                        <label for="nomor_resi" class="block text-sm font-medium text-neutral-900">
                            Nomor Resi <span id="resi-required-mark" class="text-red-600 hidden">*</span>
                        </label>
                        <input id="nomor_resi"
                               name="nomor_resi"
                               type="text"
                               value="{{ old('nomor_resi', $order->nomor_resi) }}"
                               placeholder="Masukkan nomor resi pengiriman"
                               class="mt-1.5 w-full border border-gray-300 rounded-lg px-3 py-2 font-mono text-sm focus:outline-none focus:border-neutral-900">
                        <p class="text-xs text-gray-500 mt-1">Wajib diisi saat mengubah status menjadi <strong>Dikirim</strong>.</p>
                    </div>
                @endif

                <div>
                    <label for="estimasi_selesai" class="block text-sm font-medium text-neutral-900">Estimasi Selesai Produksi</label>
                    <input id="estimasi_selesai"
                           name="estimasi_selesai"
                           type="date"
                           value="{{ old('estimasi_selesai', $order->estimasi_selesai?->format('Y-m-d')) }}"
                           class="mt-1.5 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
                </div>

                <div>
                    <label for="catatan_admin" class="block text-sm font-medium text-neutral-900">Catatan Admin (Internal / Log)</label>
                    <textarea id="catatan_admin"
                              name="catatan_admin"
                              rows="3"
                              placeholder="Catatan progres jahit/batik, jadwal ambil booth, atau alasan pembatalan..."
                              class="mt-1.5 w-full border border-gray-300 rounded-lg p-3 text-sm focus:outline-none focus:border-neutral-900">{{ old('catatan_admin', $order->catatan_admin) }}</textarea>
                </div>

                <button type="submit"
                        class="w-full bg-neutral-900 hover:bg-neutral-800 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition">
                    Simpan Pembaruan Pesanan
                </button>
            </form>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const statusSelect = document.getElementById('order_status');
    const resiInput = document.getElementById('nomor_resi');
    const resiMark = document.getElementById('resi-required-mark');

    if (!statusSelect || !resiInput) return;

    const syncResiRequirement = () => {
        const isShipped = statusSelect.value === 'dikirim';
        resiInput.required = isShipped;
        if (resiMark) {
            resiMark.classList.toggle('hidden', !isShipped);
        }
    };

    statusSelect.addEventListener('change', syncResiRequirement);
    syncResiRequirement();
});
</script>
@endsection