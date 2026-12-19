@php
    $selectedEventId = old('event_id', $isEdit ? $product->event_id : '');
    $selectedCategories = collect(old('categories', $isEdit ? $product->categories->pluck('id')->all() : []))
        ->map(fn ($id) => (int) $id)
        ->all();

    $initialPoOpen = old('is_po_open') !== null
        ? filter_var(old('is_po_open'), FILTER_VALIDATE_BOOLEAN)
        : ($isEdit ? (bool) $product->is_po_open : true);

    $defaultIkutEvent = $isEdit
        ? ($product->event_id !== null && $product->tanggal_buka_po === null && $product->tanggal_tutup_po === null)
        : true;

    $initialIkutEvent = old('ikuti_jadwal_event') !== null
        ? filter_var(old('ikuti_jadwal_event'), FILTER_VALIDATE_BOOLEAN)
        : $defaultIkutEvent;

    $initialBukaPo = old('tanggal_buka_po', $isEdit ? $product->tanggal_buka_po?->format('Y-m-d\TH:i') : '');
    $initialTutupPo = old('tanggal_tutup_po', $isEdit ? $product->tanggal_tutup_po?->format('Y-m-d\TH:i') : '');

    if (old('variants')) {
        $initialVariants = collect(old('variants'))->values()->map(function ($variant) {
            return [
                'id' => $variant['id'] ?? '',
                'nama_varian' => $variant['nama_varian'] ?? '',
                'foto_varian_url' => '',
                'details' => collect($variant['details'] ?? [])->values()->map(function ($detail) {
                    $terpakai = (int) ($detail['terpakai_awal'] ?? 0);
                    $lockedFlag = filter_var($detail['locked_awal'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    return [
                        'id' => $detail['id'] ?? '',
                        'spesifikasi' => $detail['spesifikasi'] ?? '',
                        'harga_asli' => $detail['harga_asli'] ?? '',
                        'harga_promo' => $detail['harga_promo'] ?? '',
                        'berat_gram' => $detail['berat_gram'] ?? '',
                        'is_unlimited' => filter_var($detail['is_unlimited'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'sisa_quantity' => $detail['sisa_quantity'] ?? '',
                        'dipesan' => $terpakai,
                        'locked' => $lockedFlag || $terpakai > 0,
                    ];
                })->all(),
            ];
        })->all();
    } elseif ($isEdit && $product->variants->isNotEmpty()) {
        $initialVariants = $product->variants->map(function ($variant) {
            return [
                'id' => $variant->id,
                'nama_varian' => $variant->nama_varian,
                'foto_varian_url' => $variant->foto_varian ? \Illuminate\Support\Facades\Storage::url($variant->foto_varian) : '',
                'details' => $variant->details->map(function ($detail) {
                    $isUnlimited = $detail->quantity === null;
                    $orderCount = (int) ($detail->order_items_count ?? 0);
                    return [
                        'id' => $detail->id,
                        'spesifikasi' => $detail->spesifikasi,
                        'harga_asli' => $detail->harga_asli,
                        'harga_promo' => $detail->harga_promo ?? '',
                        'berat_gram' => $detail->berat_gram,
                        'is_unlimited' => $isUnlimited,
                        'sisa_quantity' => $isUnlimited ? '' : max(0, $detail->quantity - $detail->quantity_terpakai),
                        'dipesan' => (int) $detail->quantity_terpakai,
                        'locked' => $detail->quantity_terpakai > 0 || $orderCount > 0,
                    ];
                })->values()->all(),
            ];
        })->values()->all();
    } else {
        $initialVariants = [[
            'id' => '',
            'nama_varian' => '',
            'foto_varian_url' => '',
            'details' => [[
                'id' => '',
                'spesifikasi' => '',
                'harga_asli' => '',
                'harga_promo' => '',
                'berat_gram' => '',
                'is_unlimited' => false,
                'sisa_quantity' => '',
                'dipesan' => 0,
                'locked' => false,
            ]],
        ]];
    }
@endphp

@push('head')
<style>
    .kmk-step-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        flex-shrink: 0;
        background-color: #1B365D;
        color: #FFFFFF;
        font-size: 12px;
        font-weight: 700;
        line-height: 1;
    }

    .kmk-grid-12 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .kmk-grid-2 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .kmk-grid-po {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        align-items: start;
    }

    @media (min-width: 768px) {
        .kmk-grid-12 { grid-template-columns: repeat(12, minmax(0, 1fr)); }
        .kmk-span-5 { grid-column: span 5 / span 5; }
        .kmk-span-4 { grid-column: span 4 / span 4; }
        .kmk-span-3 { grid-column: span 3 / span 3; }
        .kmk-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1024px) {
        .kmk-grid-po { grid-template-columns: 7fr 5fr; }
    }

    .kmk-label {
        display: block;
        margin-bottom: 6px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #0F172A;
    }

    .kmk-control {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        border: 1px solid #64748B;
        background-color: #FFFFFF;
        color: #0F172A;
        font-size: 14px;
        box-sizing: border-box;
    }
    .kmk-control:focus,
    .kmk-control-sm:focus,
    .kmk-textarea:focus {
        outline: 2px solid #1B365D;
        outline-offset: 0;
        border-color: #1B365D;
    }
    .kmk-control:disabled,
    .kmk-control-sm:disabled {
        border-color: #CBD5E1;
        background-color: #F1F5F9;
        color: #64748B;
        cursor: not-allowed;
    }

    .kmk-textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #64748B;
        background-color: #FFFFFF;
        color: #0F172A;
        font-size: 14px;
        box-sizing: border-box;
        resize: vertical;
    }

    /* Multi-tag kategori */
    .kmk-tag-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .kmk-tag-label {
        position: relative;
        display: inline-flex;
        cursor: pointer;
    }
    .kmk-tag-input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
        pointer-events: none;
    }
    .kmk-tag-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 38px;
        padding: 0 14px;
        border: 1px solid #64748B;
        background-color: #FFFFFF;
        color: #0F172A;
        font-size: 13px;
        font-weight: 500;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .kmk-tag-pill:hover {
        background-color: #EFF4F9;
    }
    .kmk-tag-input:checked + .kmk-tag-pill {
        border-color: #1B365D;
        background-color: #1B365D;
        color: #FFFFFF;
        font-weight: 600;
    }
    .kmk-tag-input:checked + .kmk-tag-pill::before {
        content: "\2713";
        font-size: 12px;
        font-weight: 700;
    }
    .kmk-tag-input:focus-visible + .kmk-tag-pill {
        outline: 2px solid #1B365D;
        outline-offset: 2px;
    }

    /* Custom file picker rapi */
    .kmk-file-box {
        display: flex;
        align-items: center;
        gap: 10px;
        height: 42px;
        padding: 0 10px;
        border: 1px dashed #64748B;
        background-color: #F8FAFC;
        box-sizing: border-box;
        overflow: hidden;
    }
    .kmk-file-box-sm {
        height: 40px;
        background-color: #FFFFFF;
    }
    .kmk-file-native {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }
    .kmk-file-trigger {
        display: inline-flex;
        align-items: center;
        height: 28px;
        padding: 0 10px;
        flex-shrink: 0;
        border: 1px solid #94A3B8;
        background-color: #FFFFFF;
        color: #0F172A;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }
    .kmk-file-trigger:hover {
        background-color: #EFF4F9;
    }
    .kmk-file-name {
        font-size: 12px;
        color: #475569;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Toggle switch Card 2 */
    .kmk-switch-row {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .kmk-switch {
        position: relative;
        display: inline-flex;
        width: 48px;
        height: 26px;
        flex-shrink: 0;
        cursor: pointer;
    }
    .kmk-switch-input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
    }
    .kmk-switch-track {
        position: relative;
        display: block;
        width: 48px;
        height: 26px;
        border-radius: 9999px;
        border: 1.5px solid #64748B;
        background-color: #E2E8F0;
        transition: background-color 0.15s ease, border-color 0.15s ease;
        box-sizing: border-box;
    }
    .kmk-switch-track::after {
        content: "";
        position: absolute;
        top: 2.5px;
        left: 2.5px;
        width: 18px;
        height: 18px;
        border-radius: 9999px;
        background-color: #94A3B8;
        transition: transform 0.15s ease, background-color 0.15s ease;
    }
    .kmk-switch-input:checked + .kmk-switch-track {
        border-color: #102442;
        background-color: #FFFFFF;
    }
    .kmk-switch-input:checked + .kmk-switch-track::after {
        transform: translateX(22px);
        background-color: #1B365D;
    }
    .kmk-switch-input:focus-visible + .kmk-switch-track {
        outline: 2px solid #1B365D;
        outline-offset: 2px;
    }
    .kmk-po-box {
        border: 1.5px solid #334155;
        background-color: #FFFFFF;
        padding: 20px;
    }
    .kmk-note-blue {
        border: 1px solid #93C5FD;
        background-color: #EFF6FF;
        color: #1E3A8A;
        padding: 12px 14px;
        font-size: 12px;
        line-height: 1.45;
    }
    .kmk-note-amber {
        border: 1px dashed #D97706;
        background-color: #FFFBEB;
        color: #92400E;
        padding: 12px 14px;
        font-size: 12px;
        line-height: 1.45;
    }
    .kmk-note-gray {
        border: 1px solid #CBD5E1;
        background-color: #F8FAFC;
        color: #334155;
        padding: 12px 14px;
        font-size: 12px;
        line-height: 1.45;
    }

    /* Card 3: Variant -> Detail */
    .kmk-variant-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 12px;
        padding: 14px 16px;
        border-bottom: 1px solid #CBD5E1;
        background-color: #F8FAFC;
    }
    .kmk-variant-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 40px;
        padding: 0 12px;
        flex-shrink: 0;
        background-color: #102442;
        color: #FFFFFF;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.05em;
        white-space: nowrap;
    }
    .kmk-variant-name-col { flex: 1 1 200px; min-width: 180px; }
    .kmk-variant-foto-col { flex: 1 1 240px; min-width: 220px; }

    .kmk-control-sm {
        width: 100%;
        height: 40px;
        padding: 0 10px;
        border: 1px solid #64748B;
        background-color: #FFFFFF;
        color: #0F172A;
        font-size: 13px;
        box-sizing: border-box;
    }
    .kmk-control-sm.is-zero {
        border-color: #DC2626;
        background-color: #FEF2F2;
        color: #991B1B;
    }

    .kmk-table {
        width: 100%;
        min-width: 960px;
        border-collapse: collapse;
        text-align: left;
        font-size: 12px;
    }
    .kmk-table thead th {
        padding: 10px 12px;
        border-bottom: 1px solid #CBD5E1;
        background-color: #EFF4F9;
        color: #0F172A;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .kmk-table tbody td {
        padding: 10px 12px;
        border-bottom: 1px solid #E2E8F0;
        vertical-align: top;
    }
    .kmk-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .kmk-sisa-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 182px;
    }
    .kmk-sisa-input {
        width: 96px;
        flex-shrink: 0;
    }
    .kmk-zero-badge {
        display: inline-flex;
        align-items: center;
        height: 24px;
        padding: 0 8px;
        border: 1px solid #FCA5A5;
        background-color: #FEF2F2;
        color: #991B1B;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .kmk-zero-badge.is-hidden { display: none; }

    .kmk-dipesan-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 48px;
        height: 40px;
        padding: 0 10px;
        border: 1px solid #CBD5E1;
        background-color: #F1F5F9;
        color: #475569;
        font-size: 13px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .kmk-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 40px;
        padding: 0 14px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        flex-shrink: 0;
        box-sizing: border-box;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .kmk-btn-variant { min-width: 136px; }
    .kmk-btn-row { min-width: 84px; }
    .kmk-btn-primary-outline {
        border: 1px solid #1B365D;
        background-color: #FFFFFF;
        color: #1B365D;
        cursor: pointer;
    }
    .kmk-btn-primary-outline:hover {
        background-color: #1B365D;
        color: #FFFFFF;
    }
    .kmk-btn-danger {
        border: 1px solid #FCA5A5;
        background-color: #FFFFFF;
        color: #B91C1C;
        cursor: pointer;
    }
    .kmk-btn-danger:hover {
        background-color: #FEF2F2;
    }
    .kmk-btn-locked {
        border: 1px solid #CBD5E1;
        background-color: #F1F5F9;
        color: #64748B;
        cursor: not-allowed;
    }

    .kmk-checkbox {
        width: 18px;
        height: 18px;
        accent-color: #1B365D;
        cursor: pointer;
    }
    .kmk-err {
        margin-top: 4px;
        font-size: 11px;
        font-weight: 500;
        color: #B91C1C;
    }
    @media (prefers-reduced-motion: reduce) {
        .kmk-switch-track, .kmk-switch-track::after, .kmk-tag-pill, .kmk-btn {
            transition: none !important;
        }
    }
</style>
@endpush

<div class="space-y-6">
    @if ($errors->any())
        <div role="alert" class="space-y-1 border border-red-300 bg-red-50 px-5 py-4 text-sm text-red-700">
            <div class="font-semibold">Gagal menyimpan produk. Periksa kolom yang ditandai merah:</div>
            <ul class="list-inside list-disc space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- CARD 1: INFORMASI PRODUK --}}
    <section class="border border-garis bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis bg-shibori-muda px-6 py-4">
            <div class="flex items-center gap-3">
                <span class="kmk-step-badge">1</span>
                <h2 class="font-serif text-lg font-semibold text-tinta">Informasi Produk</h2>
            </div>
            <span class="text-xs text-badan">Multi-tag kategori &middot; Label tunggal (1 Event atau General)</span>
        </div>

        <div class="space-y-5 p-6">
            <div class="kmk-grid-12">
                <div class="kmk-span-5">
                    <label for="nama_produk" class="kmk-label">
                        Nama Produk <span class="text-red-700">*</span>
                    </label>
                    <input type="text" id="nama_produk" name="nama_produk"
                           value="{{ old('nama_produk', $product->nama_produk) }}"
                           required
                           class="kmk-control">
                    @error('nama_produk') <p class="kmk-err">{{ $message }}</p> @enderror
                </div>

                <div class="kmk-span-4">
                    <label for="event_id" class="kmk-label">Label / Event</label>
                    <select id="event_id" name="event_id" class="kmk-control">
                        <option value="">General (Non-Event)</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}"
                                    data-mulai="{{ $event->tanggal_mulai?->format('Y-m-d\TH:i') }}"
                                    data-berakhir="{{ $event->tanggal_berakhir?->format('Y-m-d\TH:i') }}"
                                    @selected((string) $selectedEventId === (string) $event->id)>
                                Event: {{ $event->nama_event }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-badan">
                        Pilih Event untuk ikut tanggal otomatis, atau General untuk selalu buka.
                    </p>
                    @error('event_id') <p class="kmk-err">{{ $message }}</p> @enderror
                </div>

                <div class="kmk-span-3">
                    <label for="status_katalog" class="kmk-label">Status Produk (Arsip)</label>
                    <select id="status_katalog" name="status_katalog" class="kmk-control">
                        <option value="aktif" @selected(old('status_katalog', $product->status_katalog ?? 'aktif') === 'aktif')>Aktif</option>
                        <option value="diarsipkan" @selected(old('status_katalog', $product->status_katalog) === 'diarsipkan')>Diarsipkan</option>
                    </select>
                    @error('status_katalog') <p class="kmk-err">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <span class="kmk-label">
                    Kategori (Multi-Tag) <span class="text-red-700">*</span>
                </span>
                <div class="kmk-tag-wrap">
                    @foreach ($categories as $category)
                        <label class="kmk-tag-label">
                            <input type="checkbox"
                                   name="categories[]"
                                   value="{{ $category->id }}"
                                   @checked(in_array((int) $category->id, $selectedCategories, true))
                                   class="kmk-tag-input">
                            <span class="kmk-tag-pill">{{ $category->nama_kategori }}</span>
                        </label>
                    @endforeach
                </div>
                @error('categories') <p class="kmk-err">{{ $message }}</p> @enderror
            </div>

            <div class="kmk-grid-2">
                <div>
                    <label for="tagline" class="kmk-label">Tagline</label>
                    <input type="text" id="tagline" name="tagline"
                           value="{{ old('tagline', $product->tagline) }}"
                           class="kmk-control">
                    @error('tagline') <p class="kmk-err">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="estimasi_produksi" class="kmk-label">Estimasi Produksi</label>
                    <input type="text" id="estimasi_produksi" name="estimasi_produksi"
                           value="{{ old('estimasi_produksi', $product->estimasi_produksi) }}"
                           placeholder="Contoh: 14 hari kerja"
                           class="kmk-control">
                    @error('estimasi_produksi') <p class="kmk-err">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="kmk-grid-2">
                <div>
                    <label for="narasi" class="kmk-label">Narasi / Deskripsi</label>
                    <textarea id="narasi" name="narasi" rows="3" class="kmk-textarea">{{ old('narasi', $product->narasi) }}</textarea>
                    @error('narasi') <p class="kmk-err">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="isi_paket" class="kmk-label">Isi Paket</label>
                    <textarea id="isi_paket" name="isi_paket" rows="3" class="kmk-textarea">{{ old('isi_paket', $product->isi_paket) }}</textarea>
                    @error('isi_paket') <p class="kmk-err">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="kmk-grid-2">
                <div>
                    <span class="kmk-label">
                        Foto Produk <span style="font-weight:400; text-transform:none; letter-spacing:0; color:#475569;">(jpg/png/webp, maks. 2 MB)</span>
                    </span>
                    <div class="kmk-file-box">
                        <input type="file" id="foto_produk" name="foto_produk" accept=".jpg,.jpeg,.png,.webp"
                               class="kmk-file-native" onchange="onFilePick(this)">
                        <label for="foto_produk" class="kmk-file-trigger">Pilih Foto</label>
                        <span class="kmk-file-name">{{ ($isEdit && $product->foto_produk) ? basename($product->foto_produk) : 'Belum ada file' }}</span>
                    </div>
                    @error('foto_produk') <p class="kmk-err">{{ $message }}</p> @enderror
                    @if ($isEdit && $product->foto_produk)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($product->foto_produk) }}"
                             alt="Foto produk saat ini"
                             style="margin-top:8px; width:64px; height:64px; object-fit:cover; border:1px solid #CBD5E1;">
                    @endif
                </div>
                <div>
                    <span class="kmk-label">
                        Size Chart <span style="font-weight:400; text-transform:none; letter-spacing:0; color:#475569;">(opsional, maks. 2 MB)</span>
                    </span>
                    <div class="kmk-file-box">
                        <input type="file" id="size_chart" name="size_chart" accept=".jpg,.jpeg,.png,.webp"
                               class="kmk-file-native" onchange="onFilePick(this)">
                        <label for="size_chart" class="kmk-file-trigger">Pilih Foto</label>
                        <span class="kmk-file-name">{{ ($isEdit && $product->size_chart) ? basename($product->size_chart) : 'Belum ada file' }}</span>
                    </div>
                    @error('size_chart') <p class="kmk-err">{{ $message }}</p> @enderror
                    @if ($isEdit && $product->size_chart)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($product->size_chart) }}"
                             alt="Size chart saat ini"
                             style="margin-top:8px; width:64px; height:64px; object-fit:cover; border:1px solid #CBD5E1;">
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- CARD 2: KONTROL BUKA/TUTUP PO --}}
    <section class="border border-garis bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis bg-shibori-muda px-6 py-4">
            <div class="flex items-center gap-3">
                <span class="kmk-step-badge">2</span>
                <h2 class="font-serif text-lg font-semibold text-tinta">Kontrol Buka/Tutup PO</h2>
            </div>
            <span class="text-xs text-badan">Default General: PO otomatis nyala &middot; Default Event: ikut tanggal Event</span>
        </div>

        <div class="p-6">
            <div class="kmk-grid-po">
                <div class="kmk-po-box space-y-4">
                    {{-- Baris 1: Toggle Pre Order Dibuka --}}
                    <div class="kmk-switch-row">
                        <input type="hidden" name="is_po_open" value="0">
                        <label class="kmk-switch">
                            <input type="checkbox"
                                   id="is_po_open"
                                   name="is_po_open"
                                   value="1"
                                   @checked($initialPoOpen)
                                   class="kmk-switch-input">
                            <span class="kmk-switch-track"></span>
                        </label>
                        <label for="is_po_open" class="text-sm font-semibold text-tinta">Pre Order Dibuka</label>
                    </div>

                    {{-- Baris 2 & 3: Khusus Label Event --}}
                    <div id="eventScheduleFields" class="space-y-4">
                        <label style="display:inline-flex; align-items:center; gap:10px; cursor:pointer;">
                            <input type="hidden" name="ikuti_jadwal_event" value="0">
                            <input type="checkbox"
                                   id="ikuti_jadwal_event"
                                   name="ikuti_jadwal_event"
                                   value="1"
                                   @checked($initialIkutEvent)
                                   class="kmk-checkbox">
                            <span class="text-sm font-medium text-tinta">Ikut tanggal PO event</span>
                        </label>

                        <div class="kmk-grid-2">
                            <div>
                                <label for="tanggal_buka_po" class="kmk-label">Tanggal Buka PO</label>
                                <input type="datetime-local"
                                       id="tanggal_buka_po"
                                       name="tanggal_buka_po"
                                       value="{{ $initialBukaPo }}"
                                       class="kmk-control font-mono tabular-nums">
                                @error('tanggal_buka_po') <p class="kmk-err">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="tanggal_tutup_po" class="kmk-label">Tanggal Tutup PO</label>
                                <input type="datetime-local"
                                       id="tanggal_tutup_po"
                                       name="tanggal_tutup_po"
                                       value="{{ $initialTutupPo }}"
                                       class="kmk-control font-mono tabular-nums">
                                @error('tanggal_tutup_po') <p class="kmk-err">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div id="generalScheduleNotice" class="hidden kmk-note-gray">
                        Produk <strong>General</strong> selalu buka tanpa batas tanggal selama sisa quantity tersedia atau mode <em>Tanpa Batas</em> aktif.
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="kmk-note-blue">
                        <strong>Event &amp; dicentang (default):</strong>
                        Tanggal terisi otomatis dari jadwal Event, kolom dikunci (<em>disabled</em>), dan database menyimpan <code class="font-mono">NULL</code>.
                    </div>
                    <div class="kmk-note-amber">
                        <strong>Event &amp; centang dilepas (override):</strong>
                        Tanggal Buka PO &amp; Tutup PO aktif untuk diisi manual sebagai jadwal khusus produk ini.
                    </div>
                    <div class="kmk-note-gray">
                        <strong>Label General:</strong>
                        Toggle <em>Pre Order Dibuka</em> otomatis menyala dan pengaturan tanggal disembunyikan.
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- CARD 3: VARIANT -> DETAIL --}}
    <section class="border border-garis bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis bg-shibori-muda px-6 py-4">
            <div class="flex items-center gap-3">
                <span class="kmk-step-badge">3</span>
                <h2 class="font-serif text-lg font-semibold text-tinta">Variant (Warna) &rarr; Detail (Spesifikasi Unik)</h2>
            </div>
            <button type="button" onclick="addVariant()" class="kmk-btn kmk-btn-primary-outline">
                + Tambah Variant
            </button>
        </div>

        <div class="space-y-5 p-6">
            <div id="variantsContainer" class="space-y-5"></div>

            <div class="flex flex-wrap justify-between gap-2 kmk-note-gray">
                <span>
                    <strong>Validasi:</strong>
                    Harga promo &lt; Harga asli &middot; Berat &ge; 1 gram &middot; Sisa Quantity wajib &ge; 0 jika <em>Tanpa Batas</em> tidak dicentang.
                </span>
                <span class="font-mono">NULL (Tanpa Batas) != 0 (Habis)</span>
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>
    (function () {
        var INITIAL_VARIANTS = @js($initialVariants);
        var FORM_ERRORS = @js($errors->messages());
        var INITIAL_BUKA_CUSTOM = @js($initialBukaPo);
        var INITIAL_TUTUP_CUSTOM = @js($initialTutupPo);

        var nextVariantIndex = 0;

        function escHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (ch) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[ch];
            });
        }

        function fieldError(key) {
            return FORM_ERRORS[key] ? '<p class="kmk-err">' + escHtml(FORM_ERRORS[key][0]) + '</p>' : '';
        }

        window.onFilePick = function (input) {
            var nameEl = input.parentElement.querySelector('.kmk-file-name');
            if (!nameEl) { return; }
            nameEl.textContent = (input.files && input.files[0]) ? input.files[0].name : 'Belum ada file';
        };

        var eventSelect = document.getElementById('event_id');
        var poToggle = document.getElementById('is_po_open');
        var ikutCheckbox = document.getElementById('ikuti_jadwal_event');
        var eventFields = document.getElementById('eventScheduleFields');
        var generalNotice = document.getElementById('generalScheduleNotice');
        var bukaInput = document.getElementById('tanggal_buka_po');
        var tutupInput = document.getElementById('tanggal_tutup_po');

        function syncScheduleUI(fromUserChange) {
            var selectedOption = eventSelect.options[eventSelect.selectedIndex];
            var isEvent = eventSelect.value !== '';

            if (!isEvent) {
                if (fromUserChange) {
                    poToggle.checked = true;
                }
                eventFields.classList.add('hidden');
                generalNotice.classList.remove('hidden');
                bukaInput.disabled = true;
                tutupInput.disabled = true;
                return;
            }

            eventFields.classList.remove('hidden');
            generalNotice.classList.add('hidden');

            if (fromUserChange) {
                ikutCheckbox.checked = true;
            }

            var eventMulai = selectedOption.dataset.mulai || '';
            var eventBerakhir = selectedOption.dataset.berakhir || '';

            if (ikutCheckbox.checked) {
                bukaInput.value = eventMulai;
                tutupInput.value = eventBerakhir;
                bukaInput.disabled = true;
                tutupInput.disabled = true;
            } else {
                if (!fromUserChange) {
                    bukaInput.value = INITIAL_BUKA_CUSTOM || eventMulai;
                    tutupInput.value = INITIAL_TUTUP_CUSTOM || eventBerakhir;
                }
                bukaInput.disabled = false;
                tutupInput.disabled = false;
            }
        }

        eventSelect.addEventListener('change', function () { syncScheduleUI(true); });
        ikutCheckbox.addEventListener('change', function () {
            var selectedOption = eventSelect.options[eventSelect.selectedIndex];
            if (ikutCheckbox.checked) {
                bukaInput.value = selectedOption.dataset.mulai || '';
                tutupInput.value = selectedOption.dataset.berakhir || '';
                bukaInput.disabled = true;
                tutupInput.disabled = true;
            } else {
                bukaInput.disabled = false;
                tutupInput.disabled = false;
            }
        });

        window.addVariant = function (data) {
            var vIndex = nextVariantIndex++;
            var v = data || {
                id: '',
                nama_varian: '',
                foto_varian_url: '',
                details: [{
                    id: '', spesifikasi: '', harga_asli: '', harga_promo: '',
                    berat_gram: '', is_unlimited: false, sisa_quantity: '', dipesan: 0, locked: false
                }]
            };

            var hasLockedDetail = (v.details || []).some(function (d) { return Boolean(d.locked); });
            var variantBtnClass = 'kmk-btn kmk-btn-variant kmk-btn-danger';
            var fileId = 'variant-foto-' + vIndex;
            var existingFileName = v.foto_varian_url ? 'Foto tersimpan' : 'Belum ada file';

            var card = document.createElement('div');
            card.className = 'variant-card border border-garis bg-white';
            card.dataset.vIndex = String(vIndex);
            card.dataset.nextDetail = '0';
            card.dataset.variantId = String(v.id || '');
            card.dataset.hasHistory = hasLockedDetail ? '1' : '0';

            card.innerHTML = '<div class="kmk-variant-bar">'
                    + '<span class="variant-label kmk-variant-pill">VARIANT</span>'
                    + '<input type="hidden" name="variants[' + vIndex + '][id]" value="' + escHtml(v.id) + '">'
                    + '<div class="kmk-variant-name-col">'
                        + '<label class="kmk-label" style="margin-bottom:4px;">Nama Varian (Warna) *</label>'
                        + '<input type="text" name="variants[' + vIndex + '][nama_varian]" value="' + escHtml(v.nama_varian) + '" required placeholder="Contoh: Sogan Klasik" class="kmk-control-sm">'
                        + fieldError('variants.' + vIndex + '.nama_varian')
                    + '</div>'
                    + '<div class="kmk-variant-foto-col">'
                        + '<span class="kmk-label" style="margin-bottom:4px;">Foto Varian (Opsional)</span>'
                        + '<div style="display:flex; align-items:center; gap:8px;">'
                            + '<div class="kmk-file-box kmk-file-box-sm" style="flex:1; min-width:0;">'
                                + '<input type="file" id="' + fileId + '" name="variants[' + vIndex + '][foto_varian]" accept=".jpg,.jpeg,.png,.webp" class="kmk-file-native" onchange="onFilePick(this)">'
                                + '<label for="' + fileId + '" class="kmk-file-trigger">Pilih Foto</label>'
                                + '<span class="kmk-file-name">' + existingFileName + '</span>'
                            + '</div>'
                            + (v.foto_varian_url ? '<img src="' + escHtml(v.foto_varian_url) + '" alt="Foto varian" style="width:40px; height:40px; flex-shrink:0; object-fit:cover; border:1px solid #CBD5E1;">' : '')
                        + '</div>'
                        + fieldError('variants.' + vIndex + '.foto_varian')
                    + '</div>'
                    + '<button type="button" onclick="removeVariant(this)" class="' + variantBtnClass + '">Hapus Variant</button>'
                + '</div>'
                + '<div class="overflow-x-auto">'
                    + '<table class="kmk-table">'
                        + '<thead>'
                            + '<tr>'
                                + '<th scope="col" style="min-width:150px;">Spesifikasi / Ukuran *</th>'
                                + '<th scope="col" style="width:132px;">Harga Asli (Rp) *</th>'
                                + '<th scope="col" style="width:132px;">Harga Promo (Rp)</th>'
                                + '<th scope="col" style="width:105px;">Berat (g) *</th>'
                                + '<th scope="col" style="width:100px; text-align:center;">Tanpa Batas</th>'
                                + '<th scope="col" style="width:205px;">Sisa Quantity (Replace) *</th>'
                                + '<th scope="col" style="width:80px; text-align:center;">Dipesan</th>'
                                + '<th scope="col" style="width:108px; text-align:right;">Aksi</th>'
                            + '</tr>'
                        + '</thead>'
                        + '<tbody class="details-body"></tbody>'
                    + '</table>'
                + '</div>'
                + '<div class="flex flex-wrap items-center justify-between gap-2 border-t border-garis bg-kanvas px-4 py-3">'
                    + '<span class="text-xs text-badan">Jika variant/detail yang sudah pernah dipesan dihapus, data akan diarsipkan dan tidak bisa dikembalikan.</span>'
                    + '<button type="button" onclick="addDetailRow(this.closest(\'.variant-card\'))" class="kmk-btn kmk-btn-primary-outline">'
                        + '+ Tambah Detail'
                    + '</button>'
                + '</div>';

            document.getElementById('variantsContainer').appendChild(card);

            (v.details || []).forEach(function (detail) {
                addDetailRow(card, detail);
            });
            refreshVariantLabelsAndSummary();
        };

        window.addDetailRow = function (card, data) {
            var vIndex = card.dataset.vIndex;
            var dIndex = Number(card.dataset.nextDetail || 0);
            card.dataset.nextDetail = String(dIndex + 1);

            var d = data || {
                id: '', spesifikasi: '', harga_asli: '', harga_promo: '',
                berat_gram: '', is_unlimited: false, sisa_quantity: '', dipesan: 0, locked: false
            };

            var isUnlimited = Boolean(d.is_unlimited);
            var locked = Boolean(d.locked);
            var prefix = 'variants.' + vIndex + '.details.' + dIndex;
            var rowBtnClass = 'kmk-btn kmk-btn-row kmk-btn-danger';

            var tr = document.createElement('tr');
            tr.className = 'detail-row';
            tr.dataset.dipesan = String(d.dipesan || 0);
            tr.dataset.detailId = String(d.id || '');
            tr.dataset.hasHistory = locked ? '1' : '0';
            tr.innerHTML = '<td>'
                    + '<input type="hidden" name="variants[' + vIndex + '][details][' + dIndex + '][id]" value="' + escHtml(d.id) + '">'
                    + '<input type="hidden" name="variants[' + vIndex + '][details][' + dIndex + '][terpakai_awal]" value="' + escHtml(d.dipesan || 0) + '">'
                    + '<input type="hidden" name="variants[' + vIndex + '][details][' + dIndex + '][locked_awal]" value="' + (locked ? '1' : '0') + '">'
                    + '<input type="text" name="variants[' + vIndex + '][details][' + dIndex + '][spesifikasi]" value="' + escHtml(d.spesifikasi) + '" required placeholder="M / 750 ml" class="kmk-control-sm">'
                    + fieldError(prefix + '.spesifikasi')
                + '</td>'
                + '<td>'
                    + '<input type="number" min="1" step="1" name="variants[' + vIndex + '][details][' + dIndex + '][harga_asli]" value="' + escHtml(d.harga_asli) + '" required class="kmk-control-sm font-mono tabular-nums">'
                    + fieldError(prefix + '.harga_asli')
                + '</td>'
                + '<td>'
                    + '<input type="number" min="1" step="1" name="variants[' + vIndex + '][details][' + dIndex + '][harga_promo]" value="' + escHtml(d.harga_promo) + '" placeholder="opsional" class="kmk-control-sm font-mono tabular-nums">'
                    + fieldError(prefix + '.harga_promo')
                + '</td>'
                + '<td>'
                    + '<input type="number" min="1" step="1" name="variants[' + vIndex + '][details][' + dIndex + '][berat_gram]" value="' + escHtml(d.berat_gram) + '" required class="kmk-control-sm font-mono tabular-nums">'
                    + fieldError(prefix + '.berat_gram')
                + '</td>'
                + '<td style="text-align:center; vertical-align:middle;">'
                    + '<input type="hidden" name="variants[' + vIndex + '][details][' + dIndex + '][is_unlimited]" value="0">'
                    + '<input type="checkbox" aria-label="Tanpa batas" name="variants[' + vIndex + '][details][' + dIndex + '][is_unlimited]" value="1" '
                    + 'class="unlimited-toggle kmk-checkbox" '
                    + (isUnlimited ? 'checked ' : '')
                    + 'onchange="onUnlimitedChange(this)">'
                + '</td>'
                + '<td>'
                    + '<div class="kmk-sisa-wrap">'
                        + '<input type="number" min="0" step="1" name="variants[' + vIndex + '][details][' + dIndex + '][sisa_quantity]" '
                        + 'value="' + escHtml(isUnlimited ? '' : d.sisa_quantity) + '" '
                        + 'placeholder="' + (isUnlimited ? 'Tanpa batas' : 'min. 0') + '" '
                        + (isUnlimited ? 'disabled ' : 'required ')
                        + 'oninput="onSisaInput(this)" '
                        + 'class="sisa-input kmk-control-sm kmk-sisa-input font-mono tabular-nums" style="font-weight:700;">'
                        + '<span class="zero-badge kmk-zero-badge is-hidden">0 = Habis</span>'
                    + '</div>'
                    + fieldError(prefix + '.sisa_quantity')
                + '</td>'
                + '<td style="text-align:center;">'
                    + '<div class="kmk-dipesan-box font-mono">' + Number(d.dipesan || 0) + '</div>'
                + '</td>'
                + '<td style="text-align:right;">'
                    + '<button type="button" onclick="removeDetailRow(this)" class="' + rowBtnClass + '">Hapus</button>'
                + '</td>';

            card.querySelector('.details-body').appendChild(tr);
            updateZeroBadge(tr);
            refreshVariantLabelsAndSummary();
        };

        window.onUnlimitedChange = function (checkbox) {
            var tr = checkbox.closest('.detail-row');
            var input = tr.querySelector('.sisa-input');
            input.disabled = checkbox.checked;
            input.required = !checkbox.checked;
            input.placeholder = checkbox.checked ? 'Tanpa batas' : 'min. 0';
            if (checkbox.checked) {
                input.value = '';
            }
            updateZeroBadge(tr);
            refreshVariantLabelsAndSummary();
        };

        window.onSisaInput = function (input) {
            updateZeroBadge(input.closest('.detail-row'));
            refreshVariantLabelsAndSummary();
        };

        function updateZeroBadge(tr) {
            var input = tr.querySelector('.sisa-input');
            var badge = tr.querySelector('.zero-badge');
            var isZero = !input.disabled && input.value.trim() === '0';

            badge.classList.toggle('is-hidden', !isZero);
            input.classList.toggle('is-zero', isZero);
        }

        window.removeDetailRow = function (button) {
            var card = button.closest('.variant-card');
            var row = button.closest('.detail-row');
            if (card.querySelectorAll('.detail-row').length <= 1) {
                alert('Setiap variant wajib memiliki minimal 1 detail.');
                return;
            }
            if (row.dataset.detailId) {
                var ok = confirm('Yakin ingin menghapus data ini? Jika sudah pernah dipesan, data akan diarsipkan dan tidak bisa dikembalikan.');
                if (!ok) {
                    return;
                }
            }
            row.remove();
            refreshVariantLabelsAndSummary();
        };

        window.removeVariant = function (button) {
            var container = document.getElementById('variantsContainer');
            var card = button.closest('.variant-card');
            if (container.querySelectorAll('.variant-card').length <= 1) {
                alert('Minimal harus ada 1 variant produk.');
                return;
            }
            if (card.dataset.variantId) {
                var ok = confirm('Yakin ingin menghapus data ini? Jika sudah pernah dipesan, data akan diarsipkan dan tidak bisa dikembalikan.');
                if (!ok) {
                    return;
                }
            }
            card.remove();
            refreshVariantLabelsAndSummary();
        };

        function refreshVariantLabelsAndSummary() {
            var cards = document.querySelectorAll('.variant-card');
            var totalDetails = 0;
            var limitedCount = 0;
            var unlimitedCount = 0;
            var totalSisa = 0;
            var totalDipesan = 0;

            cards.forEach(function (card, idx) {
                card.querySelector('.variant-label').textContent = 'VARIANT ' + (idx + 1);
                card.querySelectorAll('.detail-row').forEach(function (tr) {
                    totalDetails++;
                    totalDipesan += Number(tr.dataset.dipesan || 0);
                    if (tr.querySelector('.unlimited-toggle').checked) {
                        unlimitedCount++;
                    } else {
                        limitedCount++;
                        var val = tr.querySelector('.sisa-input').value.trim();
                        if (val !== '') {
                            totalSisa += Number(val);
                        }
                    }
                });
            });

            var sisaLabel = unlimitedCount > 0
                ? (limitedCount > 0 ? totalSisa + ' pcs + Tanpa Batas' : 'Tanpa Batas')
                : totalSisa + ' pcs';

            var summaryEl = document.getElementById('formSummary');
            if (summaryEl) {
                summaryEl.textContent =
                    'Ringkasan: ' + cards.length + ' Variant · ' + totalDetails + ' Detail (' + limitedCount + ' terbatas, ' + unlimitedCount + ' tanpa batas) · Sisa Quantity: ' + sisaLabel + ' · Dipesan: ' + totalDipesan + ' pcs';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            syncScheduleUI(false);
            INITIAL_VARIANTS.forEach(function (variant) { addVariant(variant); });
        });
    })();
</script>
@endpush