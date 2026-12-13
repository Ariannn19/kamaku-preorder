@php
    $inputClass = 'mt-1.5 min-h-11 w-full border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori';
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 border border-red-400 bg-red-50 p-4 text-sm text-red-900">
        <div class="font-semibold">Periksa kembali isian form:</div>
        <ul class="mt-1 list-disc space-y-0.5 pl-5">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<p class="mb-4 text-xs text-badan">Isian bertanda bintang (<span aria-hidden="true" class="text-red-700">*</span>) wajib diisi.</p>

{{-- Grid 3 Kolom Utama --}}
<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
    <div>
        <label for="nama_produk" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
            Nama Produk <span aria-hidden="true" class="text-red-700">*</span>
        </label>
        <input type="text"
               id="nama_produk"
               name="nama_produk"
               value="{{ old('nama_produk', $product->nama_produk ?? '') }}"
               required
               placeholder="Contoh: Kemeja Shibori Indigo Bandung"
               class="{{ $inputClass }}">
    </div>

    <div>
        <span class="block text-xs font-semibold uppercase tracking-wider text-tinta">Kategori (Multi-Tag)</span>
        <div class="mt-1.5 flex min-h-11 flex-wrap items-center gap-2 border border-slate-500 bg-white px-3 py-2">
            @php
                $selectedCats = old('categories', isset($product) ? $product->categories->pluck('id')->toArray() : []);
            @endphp
            @forelse ($categories as $cat)
                <label class="inline-flex cursor-pointer items-center gap-1.5 border border-garis bg-kanvas px-2 py-1 text-xs font-medium text-tinta hover:border-shibori hover:bg-shibori-muda">
                    <input type="checkbox"
                           name="categories[]"
                           value="{{ $cat->id }}"
                           @checked(in_array($cat->id, $selectedCats))
                           class="accent-shibori">
                    <span>{{ $cat->nama_kategori }}</span>
                </label>
            @empty
                <span class="text-xs text-badan">Belum ada kategori</span>
            @endforelse
        </div>
    </div>

    <div>
        <label for="event_id" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Event (Kosongkan untuk PO General)</label>
        <select id="event_id" name="event_id" class="{{ $inputClass }}">
            <option value="">Non-Event (PO General)</option>
            @foreach ($events as $event)
                <option value="{{ $event->id }}" @selected(old('event_id', $product->event_id ?? '') == $event->id)>
                    {{ $event->nama_event }} (s.d. {{ $event->tanggal_berakhir->format('d M Y') }})
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="tanggal_buka_po" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Tanggal Buka PO (Opsional)</label>
        <input type="datetime-local"
               id="tanggal_buka_po"
               name="tanggal_buka_po"
               value="{{ old('tanggal_buka_po', isset($product->tanggal_buka_po) ? $product->tanggal_buka_po->format('Y-m-d\TH:i') : '') }}"
               class="{{ $inputClass }} tabular-nums">
    </div>

    <div>
        <label for="tanggal_tutup_po" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Tanggal Tutup PO (Opsional)</label>
        <input type="datetime-local"
               id="tanggal_tutup_po"
               name="tanggal_tutup_po"
               value="{{ old('tanggal_tutup_po', isset($product->tanggal_tutup_po) ? $product->tanggal_tutup_po->format('Y-m-d\TH:i') : '') }}"
               class="{{ $inputClass }} tabular-nums">
    </div>

    <div>
        <label for="estimasi_produksi" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Estimasi Durasi Produksi</label>
        <input type="text"
               id="estimasi_produksi"
               name="estimasi_produksi"
               value="{{ old('estimasi_produksi', $product->estimasi_produksi ?? '') }}"
               placeholder="Contoh: 14-21 hari kerja"
               class="{{ $inputClass }}">
    </div>

    <div>
        <label for="tagline" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Tagline Produk</label>
        <input type="text"
               id="tagline"
               name="tagline"
               value="{{ old('tagline', $product->tagline ?? '') }}"
               placeholder="Contoh: Edisi Terbatas Pewarna Alam Indigo"
               class="{{ $inputClass }}">
    </div>

    <div>
        <label for="maks_qty_per_order" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Maks. Qty per Order (Opsional)</label>
        <input type="number"
               min="1"
               id="maks_qty_per_order"
               name="maks_qty_per_order"
               value="{{ old('maks_qty_per_order', $product->maks_qty_per_order ?? '') }}"
               placeholder="Kosongkan jika tanpa batas"
               class="{{ $inputClass }} tabular-nums">
    </div>

    <div>
        <label for="status_katalog" class="block text-xs font-semibold uppercase tracking-wider text-tinta">
            Status Katalog <span aria-hidden="true" class="text-red-700">*</span>
        </label>
        <select id="status_katalog" name="status_katalog" required class="{{ $inputClass }}">
            <option value="aktif" @selected(old('status_katalog', $product->status_katalog ?? 'aktif') === 'aktif')>Aktif</option>
            <option value="diarsipkan" @selected(old('status_katalog', $product->status_katalog ?? '') === 'diarsipkan')>Diarsipkan</option>
        </select>
    </div>
</div>

{{-- Deskripsi, Isi Paket & Unggah Foto --}}
<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
    <div class="space-y-4 md:col-span-2">
        <div>
            <label for="narasi" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Deskripsi / Narasi Produk</label>
            <textarea id="narasi"
                      name="narasi"
                      rows="3"
                      placeholder="Ceritakan bahan, detail motif shibori, dan keunggulan produk..."
                      class="mt-1.5 w-full border border-slate-500 bg-white p-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">{{ old('narasi', $product->narasi ?? '') }}</textarea>
        </div>

        <div>
            <label for="isi_paket" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Isi Paket Pre-Order</label>
            <textarea id="isi_paket"
                      name="isi_paket"
                      rows="2"
                      placeholder="Contoh: 1x Kemeja Shibori, 1x Care Instruction Card, Kemasan Eksklusif"
                      class="mt-1.5 w-full border border-slate-500 bg-white p-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">{{ old('isi_paket', $product->isi_paket ?? '') }}</textarea>
        </div>
    </div>

    <div class="space-y-4">
        <div>
            <label for="foto_produk" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Foto Produk (Maks. 2MB)</label>
            <div class="mt-1.5 border border-dashed border-slate-500 bg-kanvas p-3.5">
                <span class="block text-xs font-semibold text-tinta">Unggah Foto Produk</span>
                <span class="mt-0.5 block text-[11px] text-badan">Format JPG, PNG, atau WEBP</span>
                <input type="file"
                       id="foto_produk"
                       name="foto_produk"
                       accept="image/jpeg,image/png,image/webp"
                       class="mt-2 w-full text-xs text-badan file:mr-3 file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-tinta">
            </div>
            @if (!empty($product->foto_produk))
                <p class="mt-1 truncate text-[11px] text-badan">Terunggah: {{ $product->foto_produk }}</p>
            @endif
        </div>

        <div>
            <label for="size_chart" class="block text-xs font-semibold uppercase tracking-wider text-tinta">Size Chart / Panduan Ukuran</label>
            <div class="mt-1.5 border border-dashed border-slate-500 bg-kanvas p-3.5">
                <span class="block text-xs font-semibold text-tinta">Unggah Size Chart</span>
                <input type="file"
                       id="size_chart"
                       name="size_chart"
                       accept="image/jpeg,image/png,image/webp"
                       class="mt-2 w-full text-xs text-badan file:mr-3 file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-tinta">
            </div>
            @if (!empty($product->size_chart))
                <p class="mt-1 truncate text-[11px] text-badan">Terunggah: {{ $product->size_chart }}</p>
            @endif
        </div>
    </div>
</div>

{{-- Panel Varian --}}
<div class="border-t border-garis pt-5">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-serif text-lg font-semibold text-tinta">
            Panel Varian <span aria-hidden="true" class="text-red-700">*</span>
        </h2>
        <button type="button"
                id="add-variant-btn"
                class="inline-flex min-h-10 items-center gap-1.5 border border-shibori bg-shibori-muda px-3.5 text-xs font-semibold text-shibori transition-colors hover:bg-shibori hover:text-white">
            <span aria-hidden="true">+</span>
            <span>Tambah Varian</span>
        </button>
    </div>

    @php
        $variants = old('variants', isset($product) ? $product->variants->toArray() : [
            ['id' => '', 'warna' => '', 'ukuran' => '', 'kuota_po' => '', 'harga_normal' => '', 'harga_diskon' => '']
        ]);
    @endphp

    <div class="overflow-x-auto border border-garis">
        <table class="min-w-full divide-y divide-garis text-left text-sm">
            <thead class="bg-shibori-muda text-xs font-semibold uppercase tracking-wider text-tinta">
                <tr>
                    <th scope="col" class="px-3 py-2.5">Warna <span aria-hidden="true" class="text-red-700">*</span></th>
                    <th scope="col" class="px-3 py-2.5">Ukuran <span aria-hidden="true" class="text-red-700">*</span></th>
                    <th scope="col" class="px-3 py-2.5">Kuota PO</th>
                    <th scope="col" class="px-3 py-2.5">Harga Normal <span aria-hidden="true" class="text-red-700">*</span></th>
                    <th scope="col" class="px-3 py-2.5">Harga Diskon</th>
                    <th scope="col" class="px-3 py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="variants-wrapper" class="divide-y divide-garis bg-white">
                @foreach ($variants as $i => $v)
                    <tr class="variant-row">
                        <td class="p-2">
                            <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $v['id'] ?? '' }}">
                            <input type="text"
                                   name="variants[{{ $i }}][warna]"
                                   value="{{ $v['warna'] ?? '' }}"
                                   placeholder="Indigo Tua"
                                   aria-label="Warna varian {{ $i + 1 }}"
                                   required
                                   class="min-h-10 w-full border border-slate-500 bg-white px-2.5 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        </td>
                        <td class="p-2">
                            <input type="text"
                                   name="variants[{{ $i }}][ukuran]"
                                   value="{{ $v['ukuran'] ?? '' }}"
                                   placeholder="M"
                                   aria-label="Ukuran varian {{ $i + 1 }}"
                                   required
                                   class="min-h-10 w-full border border-slate-500 bg-white px-2.5 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        </td>
                        <td class="p-2">
                            <input type="number"
                                   min="1"
                                   name="variants[{{ $i }}][kuota_po]"
                                   value="{{ $v['kuota_po'] ?? '' }}"
                                   placeholder="Kosong = tanpa batas"
                                   aria-label="Kuota PO varian {{ $i + 1 }}"
                                   class="min-h-10 w-full border border-slate-500 bg-white px-2.5 text-sm tabular-nums text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        </td>
                        <td class="p-2">
                            <input type="number"
                                   min="0"
                                   name="variants[{{ $i }}][harga_normal]"
                                   value="{{ $v['harga_normal'] ?? '' }}"
                                   placeholder="450000"
                                   aria-label="Harga normal varian {{ $i + 1 }}"
                                   required
                                   class="min-h-10 w-full border border-slate-500 bg-white px-2.5 text-sm tabular-nums text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        </td>
                        <td class="p-2">
                            <input type="number"
                                   min="0"
                                   name="variants[{{ $i }}][harga_diskon]"
                                   value="{{ $v['harga_diskon'] ?? '' }}"
                                   placeholder="385000"
                                   aria-label="Harga diskon varian {{ $i + 1 }}"
                                   class="min-h-10 w-full border border-slate-500 bg-white px-2.5 text-sm tabular-nums text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                        </td>
                        <td class="p-2 text-right">
                            <button type="button"
                                    class="remove-variant-btn inline-flex min-h-10 items-center border border-red-300 bg-white px-2.5 text-xs font-semibold text-red-700 hover:bg-red-50">
                                Hapus
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const wrapper = document.getElementById('variants-wrapper');
    const addBtn = document.getElementById('add-variant-btn');
    let idx = wrapper.querySelectorAll('.variant-row').length;

    const cellInputClass = 'min-h-10 w-full border border-slate-500 bg-white px-2.5 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori';

    addBtn.addEventListener('click', () => {
        const tr = document.createElement('tr');
        tr.className = 'variant-row';
        tr.innerHTML = `
            <td class="p-2">
                <input type="hidden" name="variants[${idx}][id]" value="">
                <input type="text" name="variants[${idx}][warna]" placeholder="Biru Langit" required class="${cellInputClass}">
            </td>
            <td class="p-2">
                <input type="text" name="variants[${idx}][ukuran]" placeholder="L" required class="${cellInputClass}">
            </td>
            <td class="p-2">
                <input type="number" min="1" name="variants[${idx}][kuota_po]" placeholder="Kosong = tanpa batas" class="${cellInputClass} tabular-nums">
            </td>
            <td class="p-2">
                <input type="number" min="0" name="variants[${idx}][harga_normal]" placeholder="450000" required class="${cellInputClass} tabular-nums">
            </td>
            <td class="p-2">
                <input type="number" min="0" name="variants[${idx}][harga_diskon]" placeholder="385000" class="${cellInputClass} tabular-nums">
            </td>
            <td class="p-2 text-right">
                <button type="button" class="remove-variant-btn inline-flex min-h-10 items-center border border-red-300 bg-white px-2.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
            </td>
        `;
        wrapper.appendChild(tr);
        idx++;
    });

    wrapper.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-variant-btn')) {
            if (wrapper.querySelectorAll('.variant-row').length > 1) {
                e.target.closest('.variant-row').remove();
            }
        }
    });
});
</script>