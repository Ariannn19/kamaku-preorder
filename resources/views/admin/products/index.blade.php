@extends('admin.layouts.app')

@section('title', 'Manajemen Katalog Produk')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 font-sans text-tinta">
    {{-- Header Halaman --}}
    <div class="flex flex-col justify-between gap-4 border-b border-garis pb-5 sm:flex-row sm:items-center">
        <div>
            <h1 class="font-serif text-3xl font-semibold tracking-tight text-tinta">Manajemen Katalog Produk</h1>
            <p class="mt-1.5 text-sm text-badan">Kelola katalog Full Pre-Order, jadwal buka-tutup PO, dan kuota per varian.</p>
        </div>
        <a href="{{ route('admin.products.create') }}"
           class="inline-flex min-h-11 items-center justify-center gap-2 bg-shibori px-4 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
            <span aria-hidden="true">+</span>
            <span>Tambah Katalog</span>
        </a>
    </div>

    {{-- Kartu Daftar Katalog --}}
    <div class="border border-garis bg-white">
        <div class="flex flex-col justify-between gap-3 border-b border-garis px-6 py-4 sm:flex-row sm:items-center">
            <h2 class="font-serif text-lg font-semibold text-tinta">Daftar Katalog</h2>

            <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="search-produk" class="sr-only">Cari nama produk</label>
                <input type="text"
                       id="search-produk"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari nama produk..."
                       class="min-h-11 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                <label for="filter-status-katalog" class="sr-only">Filter status katalog</label>
                <select id="filter-status-katalog"
                        name="status"
                        class="min-h-11 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="diarsipkan" @selected(request('status') === 'diarsipkan')>Diarsipkan</option>
                </select>
                <button type="submit"
                        class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-sm font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                    Filter
                </button>
                @if (request()->hasAny(['q', 'status']))
                    <a href="{{ route('admin.products.index') }}"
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
                        <th scope="col" class="px-6 py-3.5">Nama Produk</th>
                        <th scope="col" class="px-4 py-3.5">Jadwal PO</th>
                        <th scope="col" class="px-4 py-3.5">Status PO</th>
                        <th scope="col" class="px-4 py-3.5">Kuota</th>
                        <th scope="col" class="px-4 py-3.5">Status Aktif</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @forelse ($products as $product)
                        @php
                            $poStatus = $product->po_status;
                            $totalTerpakai = $product->variants->sum('kuota_terpakai');
                            $hasUnlimited = $product->variants->contains(fn ($v) => $v->kuota_po === null);
                            $totalKuota = $product->variants->sum('kuota_po');
                        @endphp
                        <tr class="transition-colors hover:bg-kanvas">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-tinta">{{ $product->nama_produk }}</div>
                                <div class="mt-0.5 text-xs text-badan">
                                    {{ $product->event ? 'Event: ' . $product->event->nama_event : 'PO General' }}
                                    @if ($product->maks_qty_per_order)
                                        &middot; Maks {{ $product->maks_qty_per_order }} pcs
                                    @endif
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-xs tabular-nums text-badan">
                                <div>Buka: {{ $product->tanggal_buka_po ? $product->tanggal_buka_po->format('d M Y H:i') : 'Langsung' }}</div>
                                <div>Tutup: {{ $product->tanggal_tutup_po ? $product->tanggal_tutup_po->format('d M Y H:i') : 'Manual' }}</div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($poStatus === 'open')
                                    <span class="inline-block border border-shibori bg-shibori-muda px-2.5 py-0.5 text-xs font-semibold text-shibori">
                                        PO Open
                                    </span>
                                @elseif ($poStatus === 'coming_soon')
                                    <span class="inline-block border border-amber-400 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                                        PO Coming Soon
                                    </span>
                                @else
                                    <span class="inline-block border border-garis bg-kanvas px-2.5 py-0.5 text-xs font-medium text-badan">
                                        PO Closed
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 font-mono text-xs font-semibold tabular-nums text-tinta">
                                {{ $totalTerpakai }} / {{ $hasUnlimited ? '∞' : $totalKuota }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($product->status_katalog === 'aktif')
                                    <span class="inline-block bg-shibori px-2.5 py-0.5 text-xs font-semibold text-white">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-block border border-garis bg-kanvas px-2.5 py-0.5 text-xs font-medium text-badan">
                                        Diarsipkan
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="inline-flex min-h-10 items-center border border-garis bg-white px-3 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                                        Edit
                                    </a>

                                    <form action="{{ route('admin.products.duplicate', $product) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex min-h-10 items-center border border-garis bg-white px-3 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                                            Duplikat
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.products.archive', $product) }}" method="POST" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex min-h-10 items-center border border-garis bg-white px-3 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                                            {{ $product->status_katalog === 'aktif' ? 'Arsipkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.products.toggle-close', $product) }}" method="POST" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex min-h-10 items-center border border-garis bg-white px-3 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                                            {{ $product->is_po_closed_manual ? 'Buka PO' : 'Tutup PO' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.products.destroy', $product) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Hapus katalog ini? Riwayat pesanan tetap aman.')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex min-h-10 items-center border border-red-300 bg-white px-3 text-xs font-semibold text-red-700 transition-colors hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-badan">
                                Belum ada katalog produk Full Pre-Order. Klik <strong>+ Tambah Katalog</strong> untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="border-t border-garis px-6 py-4">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection