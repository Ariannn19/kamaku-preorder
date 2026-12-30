@extends('admin.layouts.app')

@section('title', 'Detail Pesanan ' . $order->kode_pesanan)

@section('content')
@php
    $statusLabels = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'badge' => 'border-amber-400 bg-amber-50 text-amber-900'],
        'diproduksi' => ['label' => 'Sedang Diproduksi', 'badge' => 'border-shibori bg-shibori text-white'],
        'siap_diambil' => ['label' => 'Siap Diambil di Booth OTS', 'badge' => 'border-emerald-400 bg-emerald-50 text-emerald-900'],
        'dikirim' => ['label' => 'Dalam Pengiriman (Dikirim)', 'badge' => 'border-sky-400 bg-sky-50 text-sky-900'],
        'selesai' => ['label' => 'Selesai', 'badge' => 'border-garis bg-kanvas text-badan'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'badge' => 'border-red-400 bg-red-50 text-red-800'],
    ];

    $currentBadge = $statusLabels[$order->order_status] ?? ['label' => $order->order_status, 'badge' => 'border-garis bg-kanvas text-badan'];
    $isTerminal = in_array($order->order_status, ['selesai', 'dibatalkan'], true);
    $inputClass = 'mt-1.5 min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori';

    $paymentMeta = [
        'pending' => ['label' => 'Menunggu Pembayaran', 'class' => 'text-amber-800'],
        'settlement' => ['label' => 'Lunas', 'class' => 'text-emerald-800'],
        'expire' => ['label' => 'Kedaluwarsa', 'class' => 'text-red-700'],
        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'text-red-700'],
        'cancel' => ['label' => 'Dibatalkan', 'class' => 'text-red-700'],
        'deny' => ['label' => 'Ditolak', 'class' => 'text-red-700'],
    ];
    $currentPayment = $paymentMeta[$order->payment_status] ?? ['label' => ucfirst((string) $order->payment_status), 'class' => 'text-tinta'];

    // Normalisasi nomor WA (08xx -> 628xx) untuk Ekspedisi & OTS
    $rawPhone = (string) ($order->snapshot_no_telepon ?? '');
    $cleanPhone = preg_replace('/\D+/', '', $rawPhone);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    } elseif ($cleanPhone !== '' && ! str_starts_with($cleanPhone, '62')) {
        $cleanPhone = '62' . $cleanPhone;
    }

    $customerName = $order->snapshot_nama_penerima ?? $order->user?->name ?? 'Pelanggan';
    $waText = "Halo {$customerName}, kami dari KamaKu ingin menginformasikan terkait pesanan Anda dengan kode {$order->kode_pesanan}.";
    $waUrl = $cleanPhone !== '' ? 'https://wa.me/' . $cleanPhone . '?text=' . urlencode($waText) : null;
@endphp

<div class="mx-auto max-w-6xl space-y-6 font-sans text-tinta">
    {{-- Header Halaman --}}
    <div class="border-b border-garis pb-5">
        <nav aria-label="Breadcrumb" class="text-xs text-badan">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Daftar Pesanan</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="font-mono font-medium text-tinta">{{ $order->kode_pesanan }}</li>
            </ol>
        </nav>

        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="font-mono text-2xl font-bold tracking-tight tabular-nums text-tinta">{{ $order->kode_pesanan }}</h1>
            <span class="inline-block border px-2.5 py-0.5 text-xs font-semibold {{ $currentBadge['badge'] }}">
                {{ $currentBadge['label'] }}
            </span>
        </div>

        <p class="mt-1.5 text-xs tabular-nums text-badan">
            Dipesan pada {{ $order->created_at?->format('d M Y, H:i') }} WIB &middot;
            Status Pembayaran: <strong class="{{ $currentPayment['class'] }}">{{ $currentPayment['label'] }}</strong>
        </p>
    </div>

    @if (session('success'))
        <div role="status" class="border border-emerald-400 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="border border-red-400 bg-red-50 px-4 py-3 text-sm text-red-900">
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
            <section aria-labelledby="heading-rincian-item-po" class="border border-garis bg-white">
                <div class="border-b border-garis px-6 py-4">
                    <h2 id="heading-rincian-item-po" class="font-serif text-lg font-semibold text-tinta">Rincian Item Pre-Order</h2>
                </div>

                <div class="divide-y divide-garis">
                    @foreach ($order->items as $item)
                        @php
                            $hargaSatuan = $item->snapshot_harga_satuan ?? $item->harga_satuan ?? ($item->subtotal_item / max(1, (int) $item->qty));
                        @endphp
                        <div class="flex items-center justify-between gap-4 px-6 py-4 text-sm">
                            <div>
                                <p class="font-semibold text-tinta">{{ $item->snapshot_nama_produk }}</p>
                                <p class="mt-0.5 text-xs text-badan">
                                    Varian: <span class="text-tinta">{{ $item->snapshot_varian ?? $item->snapshot_warna ?? '-' }}</span> &middot;
                                    Spesifikasi: <span class="text-tinta">{{ $item->snapshot_spesifikasi ?? $item->snapshot_ukuran ?? '-' }}</span> &middot;
                                    Harga: <span class="tabular-nums">Rp {{ number_format($hargaSatuan, 0, ',', '.') }} &times; {{ $item->qty }} pcs</span>
                                </p>
                            </div>
                            <p class="whitespace-nowrap font-semibold tabular-nums text-tinta">
                                Rp {{ number_format($item->subtotal_item, 0, ',', '.') }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-1.5 border-t border-garis bg-kanvas px-6 py-4 text-sm">
                    <div class="flex justify-between text-badan">
                        <span>Subtotal Produk</span>
                        <span class="tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-badan">
                        <span>Ongkos Kirim</span>
                        <span class="tabular-nums">Rp {{ number_format($order->ongkos_kirim, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between border-t border-garis pt-2 text-base font-bold text-tinta">
                        <span>Total Bayar</span>
                        <span class="font-serif text-lg tabular-nums text-shibori">Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</span>
                    </div>
                </div>
            </section>

            {{-- Informasi Pelanggan & Pemenuhan --}}
            <section aria-labelledby="heading-info-pelanggan" class="space-y-4 border border-garis bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis pb-3">
                    <h2 id="heading-info-pelanggan" class="font-serif text-lg font-semibold text-tinta">Informasi Pelanggan &amp; Pemenuhan</h2>

                    @if ($waUrl)
                        <a href="{{ $waUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex min-h-10 items-center gap-2 border border-emerald-700 bg-emerald-700 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-800">
                            <span>Hubungi via WhatsApp</span>
                        </a>
                    @endif
                </div>

                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-badan">Akun Pemesan</dt>
                        <dd class="mt-0.5 font-medium text-tinta">{{ $order->user?->name ?? '-' }}</dd>
                        <dd class="text-xs text-badan">{{ $order->user?->email ?? '-' }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-badan">Metode Pemenuhan</dt>
                        <dd class="mt-0.5 font-medium text-tinta">
                            {{ $order->metode_pemenuhan === 'ots_event' ? 'Ambil di Booth OTS Event' : 'Kirim via Ekspedisi' }}
                        </dd>
                        @if ($order->event)
                            <dd class="text-xs text-badan">Event: {{ $order->event->nama_event }}</dd>
                        @endif
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-badan">No. Telepon / WhatsApp</dt>
                        <dd class="mt-0.5 font-mono text-sm tabular-nums text-tinta">{{ $rawPhone !== '' ? $rawPhone : '-' }}</dd>
                    </div>

                    @if ($order->metode_pemenuhan === 'ekspedisi')
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-badan">Penerima</dt>
                            <dd class="mt-0.5 font-medium text-tinta">{{ $order->snapshot_nama_penerima ?? '-' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-badan">Kurir &amp; Nomor Resi</dt>
                            <dd class="mt-0.5 font-medium text-tinta">{{ $order->kurir ?? '-' }}</dd>
                            <dd class="font-mono text-xs tabular-nums text-tinta">
                                {{ $order->nomor_resi ?: 'Belum diinput' }}
                            </dd>
                        </div>

                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-badan">Alamat Pengiriman (Snapshot)</dt>
                            <dd class="mt-0.5 text-sm leading-relaxed text-tinta">
                                {{ $order->snapshot_alamat_lengkap ?? '-' }}
                                @if ($order->snapshot_kode_pos)
                                    <span class="font-mono font-medium">({{ $order->snapshot_kode_pos }})</span>
                                @endif
                            </dd>
                        </div>
                    @else
                        <div class="border border-shibori/30 bg-shibori-muda p-3.5 text-xs text-tinta sm:col-span-2">
                            <p class="font-semibold text-shibori">Lokasi Booth OTS:</p>
                            <p class="mt-0.5">{{ $order->event?->lokasi_booth_ots ?? 'Booth Official KamaKu' }}</p>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Riwayat Perubahan Status (OrderStatusLog) --}}
            <section aria-labelledby="heading-riwayat-status" class="border border-garis bg-white p-6">
                <h2 id="heading-riwayat-status" class="border-b border-garis pb-3 font-serif text-lg font-semibold text-tinta">Riwayat Perubahan Status</h2>

                @if ($order->statusLogs->isEmpty())
                    <p class="mt-4 text-xs text-badan">Belum ada catatan perubahan status untuk pesanan ini.</p>
                @else
                    <ol class="mt-4 space-y-4 border-l-2 border-shibori/40 pl-4">
                        @foreach ($order->statusLogs->sortByDesc('id') as $log)
                            <li class="relative text-sm">
                                <span aria-hidden="true" class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 bg-shibori"></span>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-semibold text-tinta">
                                        {{ $statusLabels[$log->status_baru]['label'] ?? ucfirst(str_replace('_', ' ', $log->status_baru)) }}
                                    </span>
                                    <span class="text-xs tabular-nums text-badan">
                                        {{ $log->created_at?->format('d M Y, H:i') }} WIB
                                    </span>
                                </div>
                                @if ($log->keterangan)
                                    <p class="mt-0.5 text-xs leading-relaxed text-tinta">{{ $log->keterangan }}</p>
                                @endif
                                <p class="mt-0.5 text-[11px] text-badan">
                                    Oleh: {{ $log->changedBy?->name ?? 'Sistem / Webhook Midtrans' }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        {{-- Kolom Kanan: Form Kelola Status Pesanan --}}
        <aside aria-labelledby="heading-kelola-status" class="h-fit border border-garis bg-white p-6">
            <h2 id="heading-kelola-status" class="border-b border-garis pb-3 font-serif text-lg font-semibold text-tinta">Perbarui Status &amp; Pengiriman</h2>

            <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="order_status" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Status Pesanan</label>
                    <select id="order_status"
                            name="order_status"
                            class="{{ $inputClass }}"
                            {{ $isTerminal ? 'disabled' : '' }}>
                        @foreach ($allowedStatuses as $statusOption)
                            <option value="{{ $statusOption }}" {{ old('order_status', $order->order_status) === $statusOption ? 'selected' : '' }}>
                                {{ $statusLabels[$statusOption]['label'] ?? ucfirst(str_replace('_', ' ', $statusOption)) }}
                            </option>
                        @endforeach
                    </select>
                    @if ($isTerminal)
                        <input type="hidden" name="order_status" value="{{ $order->order_status }}">
                        <p class="mt-1 text-xs text-badan">Status akhir tidak dapat diubah kembali.</p>
                    @endif
                </div>

                @if ($order->metode_pemenuhan === 'ekspedisi')
                    <div>
                        <label for="kurir" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Kurir Ekspedisi</label>
                        <input id="kurir"
                               name="kurir"
                               type="text"
                               value="{{ old('kurir', $order->kurir) }}"
                               placeholder="Contoh: JNE Reguler"
                               class="{{ $inputClass }}">
                    </div>

                    <div id="resi-field-wrapper">
                        <label for="nomor_resi" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
                            Nomor Resi <span id="resi-required-mark" aria-hidden="true" class="hidden text-red-700">*</span>
                        </label>
                        <input id="nomor_resi"
                               name="nomor_resi"
                               type="text"
                               value="{{ old('nomor_resi', $order->nomor_resi) }}"
                               placeholder="Masukkan nomor resi pengiriman"
                               class="{{ $inputClass }} font-mono tabular-nums">
                        <p class="mt-1 text-xs text-badan">Wajib diisi saat mengubah status menjadi <strong>Dikirim</strong>.</p>
                    </div>
                @endif

                <div>
                    <label for="estimasi_selesai" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Estimasi Selesai Produksi</label>
                    <input id="estimasi_selesai"
                           name="estimasi_selesai"
                           type="date"
                           value="{{ old('estimasi_selesai', $order->estimasi_selesai?->format('Y-m-d')) }}"
                           class="{{ $inputClass }} tabular-nums">
                </div>

                <div>
                    <label for="catatan_admin" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Catatan Admin (Internal / Log)</label>
                    <textarea id="catatan_admin"
                              name="catatan_admin"
                              rows="3"
                              placeholder="Catatan progres jahit/batik, jadwal ambil booth, atau alasan pembatalan..."
                              class="mt-1.5 w-full border border-slate-500 bg-white p-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">{{ old('catatan_admin', $order->catatan_admin) }}</textarea>
                </div>

                <button type="submit"
                        class="flex min-h-11 w-full items-center justify-center bg-shibori px-4 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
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
