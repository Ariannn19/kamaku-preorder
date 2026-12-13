@extends('admin.layouts.app')

@section('title', 'Manajemen Katalog Produk')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>

<div class="max-w-6xl mx-auto p-6 text-neutral-900 font-sans">
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 mb-6 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Manajemen Katalog Produk</h1>
            <p class="text-sm text-gray-500 mt-0.5">Kelola katalog Full Pre-Order, jadwal buka–tutup PO, dan kuota per varian.</p>
        </div>
        <a href="{{ route('admin.products.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-neutral-900 hover:bg-neutral-800 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition">
            <span>+</span>
            <span>Tambah Katalog</span>
        </a>
    </div>

    {{-- Kartu Daftar Katalog (Sesuai Wireframe 9) --}}
    <div class="bg-white border border-gray-200 rounded-xl shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-semibold">Daftar Katalog</h2>

            <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama produk..."
                       class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:border-neutral-900">
                <select name="status" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm bg-white focus:outline-none focus:border-neutral-900">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="diarsipkan" @selected(request('status') === 'diarsipkan')>Diarsipkan</option>
                </select>
                <button type="submit" class="border border-gray-300 hover:bg-gray-100 text-sm px-3 py-1.5 rounded-lg">Filter</button>
                @if(request()->hasAny(['q', 'status']))
                    <a href="{{ route('admin.products.index') }}" class="text-xs text-gray-500 hover:underline px-1">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50/70 text-xs font-medium text-gray-500">
                        <th class="py-3.5 px-6">Nama Produk</th>
                        <th class="py-3.5 px-4">Jadwal PO</th>
                        <th class="py-3.5 px-4">Status PO</th>
                        <th class="py-3.5 px-4">Kuota</th>
                        <th class="py-3.5 px-4">Status Aktif</th>
                        <th class="py-3.5 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    @forelse($products as $product)
                        @php
                            $poStatus = $product->po_status;
                            $totalTerpakai = $product->variants->sum('kuota_terpakai');
                            $hasUnlimited = $product->variants->contains(fn ($v) => $v->kuota_po === null);
                            $totalKuota = $product->variants->sum('kuota_po');
                        @endphp
                        <tr class="hover:bg-gray-50/60 transition">
                            <td class="py-4 px-6">
                                <div class="font-semibold text-neutral-900">{{ $product->nama_produk }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    {{ $product->event ? 'Event: ' . $product->event->nama_event : 'PO General' }}
                                    @if($product->maks_qty_per_order)
                                        • Maks {{ $product->maks_qty_per_order }} pcs
                                    @endif
                                </div>
                            </td>

                            <td class="py-4 px-4 text-xs text-gray-600">
                                <div>Buka: {{ $product->tanggal_buka_po ? $product->tanggal_buka_po->format('d M Y H:i') : 'Langsung' }}</div>
                                <div>Tutup: {{ $product->tanggal_tutup_po ? $product->tanggal_tutup_po->format('d M Y H:i') : 'Manual' }}</div>
                            </td>

                            <td class="py-4 px-4">
                                @if($poStatus === 'open')
                                    <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded border border-neutral-900 bg-white text-neutral-900">
                                        PO Open
                                    </span>
                                @elseif($poStatus === 'coming_soon')
                                    <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded border border-gray-300 bg-gray-100 text-gray-700">
                                        PO Coming Soon
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded border border-gray-200 bg-gray-100 text-gray-500">
                                        PO Closed
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 px-4 text-sm text-gray-700 tabular-nums">
                                {{ $totalTerpakai }} / {{ $hasUnlimited ? '∞' : $totalKuota }}
                            </td>

                            <td class="py-4 px-4">
                                @if($product->status_katalog === 'aktif')
                                    <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded bg-neutral-900 text-white">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 text-xs font-medium rounded bg-gray-200 text-gray-700">
                                        Diarsipkan
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex flex-wrap justify-end items-center gap-1.5">
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="px-2.5 py-1 text-xs font-medium border border-gray-300 rounded-md hover:bg-gray-100">
                                        Edit
                                    </a>

                                    <form action="{{ route('admin.products.duplicate', $product) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 text-xs font-medium border border-gray-300 rounded-md hover:bg-gray-100">
                                            Duplikat
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.products.archive', $product) }}" method="POST" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="px-2.5 py-1 text-xs font-medium border border-gray-300 rounded-md hover:bg-gray-100">
                                            {{ $product->status_katalog === 'aktif' ? 'Arsipkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.products.toggle-close', $product) }}" method="POST" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="px-2.5 py-1 text-xs font-medium border border-gray-300 rounded-md hover:bg-gray-100">
                                            {{ $product->is_po_closed_manual ? 'Buka PO' : 'Tutup PO' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus katalog ini? Riwayat pesanan tetap aman.')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1 text-xs font-medium border border-gray-300 text-red-600 rounded-md hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-6 text-center text-sm text-gray-500">
                                Belum ada katalog produk Full Pre-Order. Klik <strong>+ Tambah Katalog</strong> untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection