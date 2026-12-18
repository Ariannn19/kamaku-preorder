@extends('admin.layouts.app')

@section('title', 'Produk')

@section('content')
@php
    $quantityPayloads = [];
@endphp

<div class="mx-auto max-w-6xl space-y-6 font-sans text-tinta">
    {{-- Header Halaman --}}
    <div class="flex flex-col justify-between gap-4 border-b border-garis pb-5 sm:flex-row sm:items-center">
        <div>
            <h1 class="font-serif text-3xl font-semibold tracking-tight text-tinta">Produk</h1>
            <p class="mt-1.5 text-sm text-badan">
                Kelola daftar produk, pantau sisa stok &amp; pesanan, serta atur stok real-time. Kontrol buka/tutup PO berada di halaman Edit Produk.
            </p>
        </div>
        <a href="{{ route('admin.products.create') }}"
           class="inline-flex min-h-11 items-center justify-center gap-2 bg-shibori px-4 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
            <span aria-hidden="true">+</span>
            <span>Tambah Produk</span>
        </a>
    </div>

    {{-- Notifikasi Flash --}}
    @if (session('success'))
        <div role="status" class="border border-shibori bg-shibori-muda px-4 py-3 text-sm font-medium text-shibori">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any() && session('quantity_modal_product_id'))
        <div role="alert" class="border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            Periksa kembali input sisa stok pada modal Atur Qty.
        </div>
    @endif

    {{-- Kartu Daftar Produk --}}
    <div class="border border-garis bg-white">
        <div class="flex flex-col gap-3 border-b border-garis px-6 py-4">
            <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                <h2 class="font-serif text-lg font-semibold text-tinta">Daftar Produk</h2>

                <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="search-produk" class="sr-only">Cari nama produk</label>
                    <input type="text"
                           id="search-produk"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Cari nama produk..."
                           class="min-h-11 min-w-[12rem] flex-1 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori lg:flex-none">

                    <label for="filter-tipe-produk" class="sr-only">Filter label Event atau General</label>
                    <select id="filter-tipe-produk"
                            name="tipe"
                            class="min-h-11 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="">Semua Label</option>
                        <option value="event" @selected(request('tipe') === 'event')>Event</option>
                        <option value="general" @selected(request('tipe') === 'general')>General</option>
                    </select>

                    <label for="filter-po-status" class="sr-only">Filter status PO</label>
                    <select id="filter-po-status"
                            name="po_status"
                            class="min-h-11 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="">Semua Status PO</option>
                        <option value="open" @selected(request('po_status') === 'open')>PO Open</option>
                        <option value="coming_soon" @selected(request('po_status') === 'coming_soon')>Coming Soon</option>
                        <option value="closed" @selected(request('po_status') === 'closed')>PO Closed</option>
                    </select>

                    <label for="filter-status-produk" class="sr-only">Filter status aktif atau arsip</label>
                    <select id="filter-status-produk"
                            name="status"
                            class="min-h-11 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        <option value="">Aktif / Arsip</option>
                        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                        <option value="diarsipkan" @selected(request('status') === 'diarsipkan')>Diarsipkan</option>
                    </select>

                    <button type="submit"
                            class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-sm font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                        Filter
                    </button>

                    @if (request()->hasAny(['q', 'tipe', 'po_status', 'status']))
                        <a href="{{ route('admin.products.index') }}"
                           class="inline-flex min-h-11 items-center px-2 text-xs font-medium text-badan underline underline-offset-4 hover:text-tinta">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-garis text-left text-sm">
                <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                    <tr>
                        <th scope="col" class="px-6 py-3.5">Produk &amp; Kategori</th>
                        <th scope="col" class="px-4 py-3.5">Label / Jadwal PO</th>
                        <th scope="col" class="px-4 py-3.5">Status PO</th>
                        <th scope="col" class="px-4 py-3.5">Sisa Stok &amp; Dipesan</th>
                        <th scope="col" class="px-4 py-3.5">Status</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @forelse ($products as $product)
                        @php
                            $allDetails = $product->variants->flatMap->details;
                            $totalDipesan = (int) $allDetails->sum('quantity_terpakai');
                            $hasUnlimited = $allDetails->contains(fn ($d) => $d->quantity === null);
                            $limitedDetails = $allDetails->whereNotNull('quantity');
                            $totalSisaTerbatas = (int) $limitedDetails->sum(fn ($d) => max(0, $d->quantity - $d->quantity_terpakai));
                            $unlimitedCount = $allDetails->whereNull('quantity')->count();

                            $poStatus = $product->po_status;
                            $isOverride = $product->event_id !== null && ($product->tanggal_buka_po !== null || $product->tanggal_tutup_po !== null);

                            if ($product->status_katalog === 'diarsipkan') {
                                $poNote = 'Diarsipkan admin';
                                $poNoteClass = 'text-badan';
                            } elseif (! $product->is_po_open) {
                                $poNote = 'PO ditutup manual';
                                $poNoteClass = 'text-red-700';
                            } elseif ($product->event_id !== null && (! $product->event || ! $product->event->is_po_open)) {
                                $poNote = 'Event ditutup';
                                $poNoteClass = 'text-red-700';
                            } elseif ($product->tanggal_tutup_efektif && now()->gt($product->tanggal_tutup_efektif)) {
                                $poNote = 'Periode berakhir';
                                $poNoteClass = 'text-badan';
                            } elseif ($poStatus === 'coming_soon') {
                                $poNote = 'Menunggu jadwal buka';
                                $poNoteClass = 'text-amber-900';
                            } elseif ($allDetails->isNotEmpty() && ! $hasUnlimited && $totalSisaTerbatas === 0) {
                                $poNote = 'Semua detail sisa = 0';
                                $poNoteClass = 'text-red-700';
                            } elseif ($product->is_general) {
                                $poNote = 'Auto-open (General)';
                                $poNoteClass = 'text-badan';
                            } else {
                                $poNote = 'Sedang menerima order';
                                $poNoteClass = 'text-shibori';
                            }

                            $quantityPayloads[$product->id] = [
                                'id' => $product->id,
                                'nama_produk' => $product->nama_produk,
                                'action' => route('admin.products.quantities.update', $product),
                                'variants' => $product->variants->map(fn ($variant) => [
                                    'nama_varian' => $variant->nama_varian,
                                    'details' => $variant->details->map(fn ($detail) => [
                                        'id' => $detail->id,
                                        'spesifikasi' => $detail->spesifikasi,
                                        'harga_aktif' => $detail->harga_promo ?? $detail->harga_asli,
                                        'dipesan' => (int) $detail->quantity_terpakai,
                                        'is_unlimited' => $detail->quantity === null,
                                        'sisa' => $detail->quantity === null ? '' : max(0, $detail->quantity - $detail->quantity_terpakai),
                                    ])->values(),
                                ])->values(),
                            ];
                        @endphp

                        <tr class="transition-colors hover:bg-kanvas {{ $product->status_katalog === 'diarsipkan' ? 'bg-kanvas' : '' }}">
                            <td class="px-6 py-4">
                                <div class="flex items-start gap-3">
                                    @if ($product->foto_produk)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($product->foto_produk) }}"
                                             alt="{{ $product->nama_produk }}"
                                             class="h-11 w-11 shrink-0 border border-garis object-cover">
                                    @else
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center border border-dashed border-slate-500 bg-kanvas text-[10px] font-semibold uppercase text-badan">
                                            Foto
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold {{ $product->status_katalog === 'diarsipkan' ? 'text-badan' : 'text-tinta' }}">
                                            {{ $product->nama_produk }}
                                        </div>
                                        @if ($product->categories->isNotEmpty())
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @foreach ($product->categories as $category)
                                                    <span class="border border-garis bg-kanvas px-1.5 py-0.5 text-[11px] font-medium text-tinta">
                                                        {{ $category->nama_kategori }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="mt-1 text-xs text-badan">
                                            {{ $product->variants->count() }} variant &middot; {{ $allDetails->count() }} detail
                                            @if ($unlimitedCount > 0)
                                                ({{ $unlimitedCount }} tanpa batas)
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-4 text-xs text-badan">
                                @if ($product->is_general)
                                    <span class="inline-block border border-garis bg-kanvas px-2.5 py-0.5 text-xs font-semibold text-tinta">
                                        General
                                    </span>
                                    <div class="mt-1">Selalu buka tanpa batas tanggal</div>
                                @else
                                    <span class="inline-block border border-shibori bg-shibori-muda px-2.5 py-0.5 text-xs font-semibold text-shibori">
                                        Event: {{ $product->event?->nama_event ?? '-' }}
                                    </span>
                                    @if ($isOverride)
                                        <div class="mt-1 font-semibold text-amber-900">
                                            Tanggal Khusus (Override)
                                        </div>
                                        <div class="mt-0.5 font-mono tabular-nums">
                                            {{ $product->tanggal_buka_efektif ? $product->tanggal_buka_efektif->format('d M Y H:i') : 'Langsung' }}
                                            &ndash;
                                            {{ $product->tanggal_tutup_efektif ? $product->tanggal_tutup_efektif->format('d M Y H:i') : 'Manual' }}
                                        </div>
                                    @elseif ($product->event)
                                        <div class="mt-1">
                                            Ikut tanggal Event
                                            <div class="mt-0.5 font-mono tabular-nums">
                                                {{ $product->event->tanggal_mulai?->format('d M Y') }} &ndash; {{ $product->event->tanggal_berakhir?->format('d M Y') }}
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </td>

                            {{-- Status PO Murni Informasi (Tanpa Toggle) --}}
                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($poStatus === 'open')
                                    <span class="inline-block border border-shibori bg-shibori-muda px-2.5 py-0.5 text-xs font-semibold text-shibori">
                                        PO Open
                                    </span>
                                @elseif ($poStatus === 'coming_soon')
                                    <span class="inline-block border border-amber-400 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                                        Coming Soon
                                    </span>
                                @elseif ($product->status_katalog === 'diarsipkan')
                                    <span class="inline-block border border-garis bg-kanvas px-2.5 py-0.5 text-xs font-medium text-badan">
                                        PO Closed
                                    </span>
                                @else
                                    <span class="inline-block border border-red-300 bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">
                                        PO Closed
                                    </span>
                                @endif
                                <div class="mt-1 text-xs {{ $poNoteClass }}">{{ $poNote }}</div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
                                @if ($hasUnlimited && $limitedDetails->isEmpty())
                                    <div class="font-mono text-xs font-semibold text-shibori">Tanpa Batas</div>
                                @elseif ($hasUnlimited && $limitedDetails->isNotEmpty())
                                    <div class="font-mono text-xs font-semibold tabular-nums text-tinta">{{ $totalSisaTerbatas }} pcs + &infin;</div>
                                @elseif ($totalSisaTerbatas === 0 && $allDetails->isNotEmpty())
                                    <div class="font-mono text-xs font-semibold tabular-nums text-red-700">0 pcs (Habis)</div>
                                @else
                                    <div class="font-mono text-xs font-semibold tabular-nums text-tinta">{{ $totalSisaTerbatas }} pcs tersisa</div>
                                @endif
                                <div class="mt-0.5 font-mono text-xs tabular-nums text-badan">
                                    Dipesan: {{ $totalDipesan }} pcs
                                </div>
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
                                    <button type="button"
                                            onclick="openQuantityModal({{ $product->id }})"
                                            class="inline-flex min-h-10 items-center border border-shibori bg-shibori-muda px-3 text-xs font-semibold text-shibori transition-colors hover:bg-shibori hover:text-white">
                                        Atur Qty
                                    </button>

                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="inline-flex min-h-10 items-center border border-garis bg-white px-3 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                                        Edit
                                    </a>

                                    <form action="{{ route('admin.products.archive', $product) }}" method="POST" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex min-h-10 items-center border border-garis bg-white px-3 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                                            {{ $product->status_katalog === 'aktif' ? 'Arsipkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.products.destroy', $product) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Hapus produk ini? Riwayat pesanan tetap aman.')">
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
                                Belum ada produk yang sesuai. Klik <strong>+ Tambah Produk</strong> untuk memulai.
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

{{-- Modal Atur Sisa Stok Real-Time --}}
<div id="quantityModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="quantityModalTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0F172A]/60 p-4">
    <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden border border-garis bg-white shadow-xl">
        <div class="flex items-start justify-between gap-4 border-b border-garis bg-shibori-muda px-6 py-4">
            <div>
                <h2 id="quantityModalTitle" class="font-serif text-lg font-semibold text-tinta">Atur Sisa Stok Real-Time</h2>
                <p class="mt-0.5 text-xs text-badan">
                    Mode Replace Sisa Stok. Kolom Dipesan mencakup pesanan pending dan lunas.
                </p>
            </div>
            <button type="button"
                    onclick="closeQuantityModal()"
                    aria-label="Tutup modal Atur Qty"
                    class="flex min-h-10 min-w-10 items-center justify-center border border-garis bg-white text-sm font-semibold text-tinta transition-colors hover:bg-kanvas">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 3l12 12M15 3L3 15"/></svg>
            </button>
        </div>

        <form id="quantityModalForm" method="POST" action="" class="flex min-h-0 flex-1 flex-col">
            @csrf
            @method('PATCH')

            <div id="quantityModalBody" class="flex-1 space-y-5 overflow-y-auto px-6 py-5"></div>

            <div class="mx-6 mb-4 border border-amber-400 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                <strong>Aturan Validasi:</strong> Jika <em>Tanpa Batas</em> tidak dicentang, sisa stok wajib angka &ge; 0 (<code class="font-mono">0</code> berarti Habis, bukan Unlimited).
                Dilindungi guard <code class="font-mono">terpakai_awal</code> bila ada pesanan baru masuk saat modal sedang dibuka.
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-garis bg-kanvas px-6 py-4">
                <button type="button"
                        onclick="closeQuantityModal()"
                        class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-sm font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                    Batal
                </button>
                <button type="submit"
                        class="inline-flex min-h-11 items-center bg-shibori px-5 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
                    Simpan Stok
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var QUANTITY_PAYLOADS = @js($quantityPayloads);
        var MODAL_OLD_DETAILS = @js(session('quantity_modal_product_id') ? old('details', []) : []);
        var MODAL_ERRORS = @js(session('quantity_modal_product_id') ? $errors->messages() : []);
        var REOPEN_PRODUCT_ID = @js(session('quantity_modal_product_id'));

        var modal = document.getElementById('quantityModal');
        var modalTitle = document.getElementById('quantityModalTitle');
        var modalForm = document.getElementById('quantityModalForm');
        var modalBody = document.getElementById('quantityModalBody');
        var lastTrigger = null;

        function escHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (ch) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[ch];
            });
        }

        function formatRupiah(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        }

        window.openQuantityModal = function (productId, useOld) {
            var product = QUANTITY_PAYLOADS[productId];
            if (!product) { return; }

            lastTrigger = document.activeElement;
            modalTitle.textContent = 'Atur Sisa Stok Real-Time — ' + product.nama_produk;
            modalForm.action = product.action;
            modalBody.innerHTML = '';

            product.variants.forEach(function (variant) {
                var block = document.createElement('div');
                block.className = 'space-y-2';

                var header = document.createElement('div');
                header.className = 'flex items-center justify-between border-l-4 border-shibori bg-shibori-muda px-3 py-2 text-xs font-semibold text-tinta';
                header.innerHTML = '<span>Variant: ' + escHtml(variant.nama_varian) + '</span>'
                    + '<span class="font-normal text-badan">' + variant.details.length + ' detail</span>';
                block.appendChild(header);

                var wrap = document.createElement('div');
                wrap.className = 'overflow-x-auto border border-garis';

                var rowsHtml = variant.details.map(function (detail) {
                    var oldRow = useOld ? MODAL_OLD_DETAILS[detail.id] : null;
                    var isUnlimited = oldRow ? String(oldRow.is_unlimited) === '1' : Boolean(detail.is_unlimited);
                    var sisaVal = oldRow ? (oldRow.sisa_quantity ?? '') : (detail.sisa ?? '');
                    var errKey = 'details.' + detail.id + '.sisa_quantity';
                    var errMsg = useOld && MODAL_ERRORS[errKey] ? MODAL_ERRORS[errKey][0] : '';

                    return '<tr class="border-b border-garis last:border-b-0" data-detail-row="' + detail.id + '" data-dipesan="' + detail.dipesan + '">'
                        + '<td class="px-3 py-2.5 font-semibold text-tinta">' + escHtml(detail.spesifikasi) + '</td>'
                        + '<td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs tabular-nums text-badan">' + formatRupiah(detail.harga_aktif) + '</td>'
                        + '<td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs font-semibold tabular-nums text-tinta">' + detail.dipesan + ' pcs</td>'
                        + '<td class="px-3 py-2.5 text-center">'
                            + '<input type="hidden" name="details[' + detail.id + '][is_unlimited]" value="0">'
                            + '<input type="checkbox" aria-label="Tanpa batas untuk ' + escHtml(detail.spesifikasi) + '" '
                            + 'name="details[' + detail.id + '][is_unlimited]" value="1" '
                            + 'class="h-4 w-4 accent-[#1B365D] cursor-pointer" '
                            + (isUnlimited ? 'checked ' : '')
                            + 'onchange="toggleModalUnlimited(' + detail.id + ', this.checked)">'
                        + '</td>'
                        + '<td class="px-3 py-2.5">'
                            + '<input type="hidden" name="details[' + detail.id + '][terpakai_awal]" value="' + detail.dipesan + '">'
                            + '<div class="flex items-center gap-2">'
                                + '<input type="number" min="0" step="1" '
                                + 'aria-label="Sisa stok untuk ' + escHtml(detail.spesifikasi) + '" '
                                + 'name="details[' + detail.id + '][sisa_quantity]" '
                                + 'id="modal-sisa-' + detail.id + '" '
                                + 'value="' + escHtml(sisaVal) + '" '
                                + 'placeholder="' + (isUnlimited ? 'Tanpa batas' : 'min. 0') + '" '
                                + (isUnlimited ? 'disabled ' : 'required ')
                                + 'oninput="updateModalStatus(' + detail.id + ')" '
                                + 'class="min-h-10 w-24 border border-slate-500 bg-white px-2.5 font-mono text-xs font-semibold tabular-nums text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori disabled:border-garis disabled:bg-kanvas disabled:text-badan">'
                                + '<span id="modal-hint-' + detail.id + '" class="whitespace-nowrap font-mono text-[11px] text-badan"></span>'
                            + '</div>'
                            + (errMsg ? '<div class="mt-1 text-[11px] font-medium text-red-700">' + escHtml(errMsg) + '</div>' : '')
                        + '</td>'
                        + '<td class="px-3 py-2.5 text-right">'
                            + '<span id="modal-badge-' + detail.id + '" class="inline-block whitespace-nowrap border px-2 py-0.5 text-[11px] font-semibold"></span>'
                        + '</td>'
                    + '</tr>';
                }).join('');

                wrap.innerHTML = '<table class="min-w-full border-collapse text-left text-xs">'
                    + '<thead class="border-b border-garis bg-kanvas text-[11px] font-semibold uppercase tracking-wider text-tinta">'
                        + '<tr>'
                            + '<th scope="col" class="px-3 py-2">Spesifikasi</th>'
                            + '<th scope="col" class="px-3 py-2">Harga Aktif</th>'
                            + '<th scope="col" class="px-3 py-2">Dipesan</th>'
                            + '<th scope="col" class="px-3 py-2 text-center">Tanpa Batas</th>'
                            + '<th scope="col" class="px-3 py-2">Sisa Stok (Replace)</th>'
                            + '<th scope="col" class="px-3 py-2 text-right">Status</th>'
                        + '</tr>'
                    + '</thead>'
                    + '<tbody>' + rowsHtml + '</tbody>'
                + '</table>';

                block.appendChild(wrap);
                modalBody.appendChild(block);

                variant.details.forEach(function (detail) {
                    updateModalStatus(detail.id);
                });
            });

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        };

        window.closeQuantityModal = function () {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        };

        window.toggleModalUnlimited = function (detailId, isUnlimited) {
            var input = document.getElementById('modal-sisa-' + detailId);
            input.disabled = isUnlimited;
            input.required = !isUnlimited;
            input.placeholder = isUnlimited ? 'Tanpa batas' : 'min. 0';
            if (isUnlimited) {
                input.value = '';
            }
            updateModalStatus(detailId);
        };

        window.updateModalStatus = function (detailId) {
            var row = document.querySelector('[data-detail-row="' + detailId + '"]');
            var input = document.getElementById('modal-sisa-' + detailId);
            var badge = document.getElementById('modal-badge-' + detailId);
            var hint = document.getElementById('modal-hint-' + detailId);
            var dipesan = Number(row.dataset.dipesan || 0);

            input.classList.remove('border-red-300', 'bg-red-50', 'text-red-700');

            if (input.disabled) {
                badge.className = 'inline-block whitespace-nowrap border border-shibori bg-shibori-muda px-2 py-0.5 text-[11px] font-semibold text-shibori';
                badge.textContent = 'Unlimited';
                hint.className = 'whitespace-nowrap font-mono text-[11px] text-badan';
                hint.textContent = 'DB qty = NULL';
                return;
            }

            var raw = input.value.trim();
            if (raw === '') {
                badge.className = 'inline-block whitespace-nowrap border border-garis bg-kanvas px-2 py-0.5 text-[11px] font-medium text-badan';
                badge.textContent = 'Wajib isi';
                hint.className = 'whitespace-nowrap font-mono text-[11px] text-badan';
                hint.textContent = 'min. 0';
                return;
            }

            var sisa = Number(raw);
            if (isNaN(sisa) || sisa < 0) {
                input.classList.add('border-red-300', 'bg-red-50', 'text-red-700');
                badge.className = 'inline-block whitespace-nowrap border border-red-300 bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-700';
                badge.textContent = 'Tidak valid';
                hint.className = 'whitespace-nowrap font-mono text-[11px] font-semibold text-red-700';
                hint.textContent = 'min. 0';
            } else if (sisa === 0) {
                input.classList.add('border-red-300', 'bg-red-50', 'text-red-700');
                badge.className = 'inline-block whitespace-nowrap border border-red-300 bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-700';
                badge.textContent = 'Habis';
                hint.className = 'whitespace-nowrap font-mono text-[11px] font-semibold text-red-700';
                hint.textContent = '0 = Habis';
            } else {
                badge.className = 'inline-block whitespace-nowrap border border-shibori bg-shibori-muda px-2 py-0.5 text-[11px] font-semibold text-shibori';
                badge.textContent = 'Tersedia';
                hint.className = 'whitespace-nowrap font-mono text-[11px] text-badan';
                hint.textContent = 'DB qty = ' + (dipesan + sisa);
            }
        };

        modal.addEventListener('click', function (e) {
            if (e.target === modal) { closeQuantityModal(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeQuantityModal();
            }
        });

        if (REOPEN_PRODUCT_ID) {
            openQuantityModal(REOPEN_PRODUCT_ID, true);
        }
    })();
</script>
@endpush