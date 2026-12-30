@extends('layouts.app')

@section('title', 'Pesanan Saya | KamaKu')
@section('description', 'Pantau status pembayaran, produksi, pengiriman, atau pengambilan booth OTS pesanan pre-order KamaKu.')

@section('content')
@php
    $orderList = collect($orders ?? []);
    $statusLabels = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'class' => 'border-amber-700 bg-amber-50 text-amber-900'],
        'diproduksi' => ['label' => 'Sedang Diproduksi', 'class' => 'border-shibori bg-shibori-muda text-shibori'],
        'siap_diambil' => ['label' => 'Siap Diambil di Booth', 'class' => 'border-emerald-800 bg-emerald-50 text-emerald-900'],
        'dikirim' => ['label' => 'Dalam Pengiriman', 'class' => 'border-sky-800 bg-sky-50 text-sky-900'],
        'selesai' => ['label' => 'Selesai', 'class' => 'border-slate-500 bg-slate-100 text-slate-800'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'border-red-800 bg-red-50 text-red-900'],
    ];

    $paymentLabels = [
        'pending' => ['label' => 'Menunggu Pembayaran', 'class' => 'text-amber-900'],
        'settlement' => ['label' => 'Lunas', 'class' => 'text-emerald-900'],
        'expire' => ['label' => 'Kedaluwarsa', 'class' => 'text-red-900'],
        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'text-red-900'],
        'cancel' => ['label' => 'Dibatalkan', 'class' => 'text-red-900'],
        'deny' => ['label' => 'Ditolak', 'class' => 'text-red-900'],
    ];
@endphp

<div class="space-y-8">
    <div class="border-b border-garis pb-4">
        <nav aria-label="Breadcrumb" class="text-xs text-badan">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Home</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="font-medium text-tinta">Pesanan Saya</li>
            </ol>
        </nav>
        <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Pesanan Saya</h1>
        <p class="mt-1 text-sm text-badan">Riwayat dan status pemenuhan pre-order KamaKu milik kamu.</p>
    </div>

    @if (session('success'))
        <div role="status" class="border border-emerald-800 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950">
            {{ session('error') }}
        </div>
    @endif

    @if ($orderList->isEmpty())
        <section class="border border-garis bg-white px-6 py-12 text-center">
            <h2 class="font-serif text-xl font-semibold text-tinta">Belum ada riwayat pesanan</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-badan">Pesanan pre-order yang sudah kamu checkout akan tampil di sini beserta nomor resi dan status produksinya.</p>
            <a href="{{ route('products.index') }}" class="mt-6 inline-flex min-h-11 items-center bg-shibori px-6 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta">
                Mulai Belanja Pre-Order
            </a>
        </section>
    @else
        <div class="space-y-6">
            @foreach ($orderList as $order)
                @php
                    $badge = $statusLabels[$order->order_status] ?? ['label' => ucfirst(str_replace('_', ' ', $order->order_status)), 'class' => 'border-slate-400 bg-slate-100 text-tinta'];
                    $pay = $paymentLabels[$order->payment_status] ?? ['label' => ucfirst((string) $order->payment_status), 'class' => 'text-tinta'];
                @endphp

                <article aria-label="Pesanan {{ $order->kode_pesanan }}" class="border border-garis bg-white">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-garis bg-shibori-muda p-4 sm:p-6">
                        <div class="min-w-0">
                            <p class="text-xs text-badan">Kode Pesanan</p>
                            <p class="break-all font-mono text-base font-semibold tabular-nums text-tinta">{{ $order->kode_pesanan }}</p>
                            <p class="mt-2 text-xs text-badan">
                                Dipesan pada {{ $order->created_at?->format('d M Y, H:i') ?? '-' }} WIB &middot;
                                Metode: <strong class="text-tinta">{{ $order->metode_pemenuhan === 'ots_event' ? 'Ambil di Booth OTS' : 'Ekspedisi' }}</strong>
                            </p>
                            @if (! empty($order->payment_status))
                                <p class="mt-1 text-xs text-badan">
                                    Status pembayaran: <strong class="{{ $pay['class'] }}">{{ $pay['label'] }}</strong>
                                </p>
                            @endif
                            @if ($order->order_status === 'menunggu_pembayaran' && $order->payment_expired_at)
                                <p class="mt-1 text-xs text-amber-900">
                                    Batas pembayaran: <strong class="tabular-nums">{{ $order->payment_expired_at->format('d M Y, H:i') }} WIB</strong>
                                </p>
                            @endif
                        </div>

                        <p class="border px-3 py-1.5 text-xs font-semibold {{ $badge['class'] }}">
                            <span class="sr-only">Status pesanan: </span>{{ $badge['label'] }}
                        </p>
                    </div>

                    <div class="p-4 sm:p-6">
                        <ul class="divide-y divide-garis text-sm">
                            @foreach ($order->items ?? [] as $item)
                                <li class="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="font-medium text-tinta">{{ $item->snapshot_nama_produk }}</p>
                                        <p class="mt-0.5 text-xs text-badan">Warna: {{ $item->snapshot_warna }} &middot; Ukuran: {{ $item->snapshot_ukuran }} &middot; Qty: <span class="tabular-nums">{{ $item->qty }}</span></p>
                                    </div>
                                    <p class="shrink-0 font-medium tabular-nums text-tinta">Rp {{ number_format($item->subtotal_item, 0, ',', '.') }}</p>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-5 flex flex-col gap-5 border-t border-dashed border-slate-400 pt-5 md:flex-row md:items-end md:justify-between">
                            <dl class="grid flex-1 gap-3 text-sm sm:grid-cols-2">
                                @if ($order->metode_pemenuhan === 'ekspedisi')
                                    <div>
                                        <dt class="text-xs text-badan">Penerima</dt>
                                        <dd class="text-tinta">{{ $order->snapshot_nama_penerima }} ({{ $order->snapshot_no_telepon }})</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-badan">Kurir dan Resi</dt>
                                        <dd class="text-tinta">
                                            {{ $order->kurir ?? '-' }}
                                            @if ($order->nomor_resi)
                                                &middot; Resi <span class="break-all font-medium tabular-nums">{{ $order->nomor_resi }}</span>
                                            @else
                                                (Menunggu pengiriman)
                                            @endif
                                        </dd>
                                    </div>
                                @else
                                    <div class="sm:col-span-2">
                                        <dt class="text-xs text-badan">Pengambilan</dt>
                                        <dd class="text-tinta">Booth Official KamaKu (tunjukkan kode pesanan saat pengambilan)</dd>
                                    </div>
                                @endif

                                @if ($order->estimasi_selesai)
                                    <div class="sm:col-span-2">
                                        <dt class="text-xs text-badan">Estimasi Selesai Produksi</dt>
                                        <dd class="font-medium text-tinta">{{ \Illuminate\Support\Carbon::parse($order->estimasi_selesai)->format('d M Y') }}</dd>
                                    </div>
                                @endif
                            </dl>

                            <div class="md:text-right">
                                <p class="text-xs text-badan">Total Bayar</p>
                                <p class="font-serif text-2xl font-semibold tabular-nums text-tinta">Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        @if ($order->order_status === 'menunggu_pembayaran' && $order->payment_status === 'pending')
                            <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:justify-end">
                                <form method="POST"
                                      action="{{ route('customer.orders.cancel', $order) }}"
                                      onsubmit="return confirm('Batalkan pesanan {{ $order->kode_pesanan }}? Quantity produk akan dikembalikan.')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="flex min-h-11 w-full items-center justify-center border border-red-800 bg-white px-4 text-sm font-medium text-red-800 hover:bg-red-800 hover:text-white sm:w-auto">
                                        Batalkan Pesanan
                                    </button>
                                </form>

                                @if ($order->snap_token)
                                    <button
                                        type="button"
                                        data-kode="{{ $order->kode_pesanan }}"
                                        data-snap-token="{{ $order->snap_token }}"
                                        class="btn-pay-snap flex min-h-11 w-full items-center justify-center bg-shibori px-6 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta sm:w-auto"
                                    >
                                        Bayar Sekarang
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
@php
    $snapJsUrl = config('midtrans.is_production')
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
@endphp
@if (config('midtrans.client_key'))
    <script src="{{ $snapJsUrl }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
@endif
<script>
document.addEventListener('DOMContentLoaded', () => {
    const openSnapModal = (snapToken) => {
        if (!snapToken) return;
        if (typeof window.snap === 'undefined') {
            alert('Midtrans Snap.js belum termuat. Pastikan MIDTRANS_CLIENT_KEY sudah diisi di file .env.');
            return;
        }

        window.snap.pay(snapToken, {
            onSuccess: () => {
                window.location.href = "{{ route('customer.orders.index') }}";
            },
            onPending: () => {
                window.location.href = "{{ route('customer.orders.index') }}";
            },
            onError: () => {
                alert('Pembayaran gagal diproses. Silakan coba lagi.');
            },
            onClose: () => {}
        });
    };

    document.querySelectorAll('.btn-pay-snap').forEach((btn) => {
        btn.addEventListener('click', () => openSnapModal(btn.dataset.snapToken));
    });

    const autoPayKode = @json(request()->query('pay'));
    if (autoPayKode) {
        const targetBtn = document.querySelector(`.btn-pay-snap[data-kode="${autoPayKode}"]`)
            || document.querySelector('.btn-pay-snap');
        if (targetBtn) {
            openSnapModal(targetBtn.dataset.snapToken);
        }
    }
});
</script>
@endpush
