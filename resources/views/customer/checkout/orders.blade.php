@extends('layouts.app')

@section('title', 'Pesanan Saya — KamaKu')
@section('description', 'Pantau status pembayaran, produksi, pengiriman, atau pengambilan booth OTS pesanan pre-order KamaKu.')

@section('content')
@php
    $orderList = collect($orders ?? []);
    $statusLabels = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'class' => 'border-amber-700 bg-amber-50 text-amber-900'],
        'diproduksi' => ['label' => 'Sedang Diproduksi', 'class' => 'border-sogan bg-kertas text-sogan'],
        'siap_diambil' => ['label' => 'Siap Diambil di Booth', 'class' => 'border-emerald-800 bg-emerald-50 text-emerald-900'],
        'dikirim' => ['label' => 'Dalam Pengiriman', 'class' => 'border-sky-800 bg-sky-50 text-sky-900'],
        'selesai' => ['label' => 'Selesai', 'class' => 'border-stone-500 bg-stone-100 text-stone-800'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'border-red-800 bg-red-50 text-red-900'],
    ];
@endphp

<div class="space-y-8">
    <div class="border-b border-stone-200 pb-4">
        <nav aria-label="Breadcrumb" class="text-xs text-stone-600">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-tinta hover:underline">Home</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-medium text-tinta">Pesanan Saya</li>
            </ol>
        </nav>
        <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Pesanan Saya</h1>
        <p class="mt-1 text-sm text-stone-700">Riwayat dan status pemenuhan pre-order KamaKu milik kamu.</p>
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
        <section class="border border-stone-200 bg-white px-6 py-12 text-center">
            <h2 class="font-serif text-xl font-semibold text-tinta">Belum ada riwayat pesanan</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-stone-700">Pesanan pre-order yang sudah kamu checkout akan tampil di sini beserta nomor resi dan status produksinya.</p>
            <a href="{{ route('products.index') }}" class="mt-6 inline-flex min-h-11 items-center bg-sogan px-6 text-sm font-medium text-white hover:opacity-95">
                Mulai Belanja Pre-Order
            </a>
        </section>
    @else
        <div class="space-y-5">
            @foreach ($orderList as $order)
                @php
                    $badge = $statusLabels[$order->order_status] ?? ['label' => ucfirst(str_replace('_', ' ', $order->order_status)), 'class' => 'border-stone-400 bg-stone-100 text-tinta'];
                @endphp

                <article class="border border-stone-200 bg-white p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-200 pb-4">
                        <div>
                            <p class="font-mono text-xs text-stone-600">Kode Pesanan: <strong class="text-tinta">{{ $order->kode_pesanan }}</strong></p>
                            <p class="mt-1 text-xs text-stone-600">
                                Dipesan pada {{ $order->created_at?->format('d M Y, H:i') ?? '-' }} WIB &middot;
                                Metode: <strong class="text-tinta">{{ $order->metode_pemenuhan === 'ots_event' ? 'Ambil di Booth OTS' : 'Ekspedisi' }}</strong>
                            </p>
                            @if ($order->order_status === 'menunggu_pembayaran' && $order->payment_expired_at)
                                <p class="mt-0.5 text-xs text-amber-800">
                                    Batas pembayaran: <strong>{{ $order->payment_expired_at->format('d M Y, H:i') }} WIB</strong>
                                </p>
                            @endif
                        </div>

                        <span class="border px-3 py-1 text-xs font-medium {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <ul class="divide-y divide-stone-200 py-3 text-sm">
                        @foreach ($order->items ?? [] as $item)
                            <li class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                <div>
                                    <p class="font-medium text-tinta">{{ $item->snapshot_nama_produk }}</p>
                                    <p class="text-xs text-stone-600">Warna: {{ $item->snapshot_warna }} &middot; Ukuran: {{ $item->snapshot_ukuran }} &middot; Qty: {{ $item->qty }}</p>
                                </div>
                                <p class="shrink-0 font-medium text-tinta">Rp {{ number_format($item->subtotal_item, 0, ',', '.') }}</p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-stone-200 pt-4 text-sm">
                        <div class="space-y-1 text-xs text-stone-700">
                            @if ($order->metode_pemenuhan === 'ekspedisi')
                                <p><strong class="text-tinta">Penerima:</strong> {{ $order->snapshot_nama_penerima }} ({{ $order->snapshot_no_telepon }})</p>
                                <p><strong class="text-tinta">Kurir / Resi:</strong> {{ $order->kurir ?? '-' }} {{ $order->nomor_resi ? '— ' . $order->nomor_resi : '(Menunggu pengiriman)' }}</p>
                            @else
                                <p><strong class="text-tinta">Pengambilan:</strong> Booth Official KamaKu (tunjukkan kode pesanan saat pengambilan)</p>
                            @endif

                            @if ($order->estimasi_selesai)
                                <p><strong class="text-tinta">Estimasi Selesai Produksi:</strong> {{ \Illuminate\Support\Carbon::parse($order->estimasi_selesai)->format('d M Y') }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="text-right">
                                <span class="block text-xs text-stone-600">Total Bayar</span>
                                <span class="font-serif text-lg font-semibold text-tinta">Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</span>
                            </div>

                           @if ($order->order_status === 'menunggu_pembayaran' && $order->payment_status === 'pending')
                             <form method="POST"
                                   action="{{ route('customer.orders.cancel', $order) }}"
                                   onsubmit="return confirm('Batalkan pesanan {{ $order->kode_pesanan }}? Kuota produk akan dikembalikan.')">
                                 @csrf
                                 @method('PATCH')
                                 <button type="submit"
                                         class="inline-flex min-h-11 items-center border border-red-800 bg-white px-4 text-xs font-medium text-red-800 hover:bg-red-50">
                                     Batalkan Pesanan
                                 </button>
                             </form>

                             @if ($order->snap_token)
                                 <button
                                     type="button"
                                     data-kode="{{ $order->kode_pesanan }}"
                                     data-snap-token="{{ $order->snap_token }}"
                                     class="btn-pay-snap inline-flex min-h-11 items-center bg-sogan px-5 text-xs font-medium text-white hover:opacity-95"
                                 >
                                     Bayar Sekarang
                                 </button>
                             @endif
                         @endif
                        </div>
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