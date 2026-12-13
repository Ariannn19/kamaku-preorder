@if($errors->any())
    <div class="mb-5 p-4 rounded-lg border border-red-300 bg-red-50 text-sm text-red-800">
        <div class="font-semibold mb-1">Periksa kembali isian form:</div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Grid 3 Kolom Utama (Sesuai Wireframe 9) --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
    <div>
        <label for="nama_produk" class="block text-xs font-medium text-gray-700 mb-1.5">Nama Produk *</label>
        <input type="text" id="nama_produk" name="nama_produk"
               value="{{ old('nama_produk', $product->nama_produk ?? '') }}" required
               placeholder="Contoh: Dress Batik Parang Sogan"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
    </div>

    <div>
        <label class="block text-xs font-medium text-gray-700 mb-1.5">Kategori (Multi-Tag)</label>
        <div class="border border-gray-300 rounded-lg px-3 py-2 min-h-[38px] flex flex-wrap gap-2 bg-white">
            @php
                $selectedCats = old('categories', isset($product) ? $product->categories->pluck('id')->toArray() : []);
            @endphp
            @forelse($categories as $cat)
                <label class="inline-flex items-center gap-1.5 text-xs bg-gray-100 border border-gray-300 px-2 py-0.5 rounded cursor-pointer">
                    <input type="checkbox" name="categories[]" value="{{ $cat->id }}" @checked(in_array($cat->id, $selectedCats)) class="accent-neutral-900">
                    <span>{{ $cat->nama_kategori }}</span>
                </label>
            @empty
                <span class="text-xs text-gray-400">Belum ada kategori</span>
            @endforelse
        </div>
    </div>

    <div>
        <label for="event_id" class="block text-xs font-medium text-gray-700 mb-1.5">Event (Kosongkan untuk PO General)</label>
        <select id="event_id" name="event_id"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:border-neutral-900">
            <option value="">-- Non-Event (PO General) --</option>
            @foreach($events as $event)
                <option value="{{ $event->id }}" @selected(old('event_id', $product->event_id ?? '') == $event->id)>
                    {{ $event->nama_event }} (s.d. {{ $event->tanggal_berakhir->format('d M Y') }})
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="tanggal_buka_po" class="block text-xs font-medium text-gray-700 mb-1.5">Tanggal Buka PO (Opsional)</label>
        <input type="datetime-local" id="tanggal_buka_po" name="tanggal_buka_po"
               value="{{ old('tanggal_buka_po', isset($product->tanggal_buka_po) ? $product->tanggal_buka_po->format('Y-m-d\TH:i') : '') }}"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
    </div>

    <div>
        <label for="tanggal_tutup_po" class="block text-xs font-medium text-gray-700 mb-1.5">Tanggal Tutup PO (Opsional)</label>
        <input type="datetime-local" id="tanggal_tutup_po" name="tanggal_tutup_po"
               value="{{ old('tanggal_tutup_po', isset($product->tanggal_tutup_po) ? $product->tanggal_tutup_po->format('Y-m-d\TH:i') : '') }}"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
    </div>

    <div>
        <label for="estimasi_produksi" class="block text-xs font-medium text-gray-700 mb-1.5">Estimasi Durasi Produksi</label>
        <input type="text" id="estimasi_produksi" name="estimasi_produksi"
               value="{{ old('estimasi_produksi', $product->estimasi_produksi ?? '') }}"
               placeholder="Contoh: 14-21 hari kerja"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
    </div>

    <div>
        <label for="tagline" class="block text-xs font-medium text-gray-700 mb-1.5">Tagline Produk</label>
        <input type="text" id="tagline" name="tagline"
               value="{{ old('tagline', $product->tagline ?? '') }}"
               placeholder="Contoh: Edisi Terbatas Batik Cap Bandung"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
    </div>

    <div>
        <label for="maks_qty_per_order" class="block text-xs font-medium text-gray-700 mb-1.5">Maks. Qty per Order (Opsional)</label>
        <input type="number" min="1" id="maks_qty_per_order" name="maks_qty_per_order"
               value="{{ old('maks_qty_per_order', $product->maks_qty_per_order ?? '') }}"
               placeholder="Kosongkan jika tanpa batas"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">
    </div>

    <div>
        <label for="status_katalog" class="block text-xs font-medium text-gray-700 mb-1.5">Status Katalog *</label>
        <select id="status_katalog" name="status_katalog" required
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:border-neutral-900">
            <option value="aktif" @selected(old('status_katalog', $product->status_katalog ?? 'aktif') === 'aktif')>Aktif</option>
            <option value="diarsipkan" @selected(old('status_katalog', $product->status_katalog ?? '') === 'diarsipkan')>Diarsipkan</option>
        </select>
    </div>
</div>

{{-- Deskripsi, Isi Paket & Unggah Foto (Sesuai Wireframe 9) --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="md:col-span-2 space-y-4">
        <div>
            <label for="narasi" class="block text-xs font-medium text-gray-700 mb-1.5">Deskripsi / Narasi Produk</label>
            <textarea id="narasi" name="narasi" rows="3"
                      placeholder="Ceritakan bahan, detail motif, dan keunggulan produk..."
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">{{ old('narasi', $product->narasi ?? '') }}</textarea>
        </div>

        <div>
            <label for="isi_paket" class="block text-xs font-medium text-gray-700 mb-1.5">Isi Paket Pre-Order</label>
            <textarea id="isi_paket" name="isi_paket" rows="2"
                      placeholder="Contoh: 1x Dress Batik, 1x Sabuk Kain, Thank You Card"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-neutral-900">{{ old('isi_paket', $product->isi_paket ?? '') }}</textarea>
        </div>
    </div>

    <div class="space-y-4">
        <div>
            <label for="foto_produk" class="block text-xs font-medium text-gray-700 mb-1.5">Foto Produk (Maks. 2MB)</label>
            <label for="foto_produk" class="flex flex-col items-center justify-center border border-dashed border-gray-300 rounded-lg p-4 text-center cursor-pointer hover:bg-gray-50">
                <span class="text-xs text-gray-600 font-medium">Unggah Foto Produk</span>
                <span class="text-[11px] text-gray-400 mt-0.5">JPG, PNG, WEBP</span>
                <input type="file" id="foto_produk" name="foto_produk" accept="image/jpeg,image/png,image/webp" class="mt-2 text-xs">
            </label>
            @if(!empty($product->foto_produk))
                <p class="text-[11px] text-gray-500 mt-1 truncate">Terunggah: {{ $product->foto_produk }}</p>
            @endif
        </div>

        <div>
            <label for="size_chart" class="block text-xs font-medium text-gray-700 mb-1.5">Size Chart / Panduan Ukuran</label>
            <label for="size_chart" class="flex flex-col items-center justify-center border border-dashed border-gray-300 rounded-lg p-3 text-center cursor-pointer hover:bg-gray-50">
                <span class="text-xs text-gray-600 font-medium">Unggah Size Chart</span>
                <input type="file" id="size_chart" name="size_chart" accept="image/jpeg,image/png,image/webp" class="mt-1.5 text-xs">
            </label>
            @if(!empty($product->size_chart))
                <p class="text-[11px] text-gray-500 mt-1 truncate">Terunggah: {{ $product->size_chart }}</p>
            @endif
        </div>
    </div>
</div>

{{-- Panel Varian (Persis Wireframe 9) --}}
<div class="pt-4 border-t border-gray-200">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-semibold text-neutral-900">Panel Varian *</h3>
        <button type="button" id="add-variant-btn"
                class="px-3 py-1.5 text-xs font-medium border border-gray-300 rounded-lg hover:bg-gray-100">
            + Tambah Varian
        </button>
    </div>

    @php
        $variants = old('variants', isset($product) ? $product->variants->toArray() : [
            ['id' => '', 'warna' => '', 'ukuran' => '', 'kuota_po' => '', 'harga_normal' => '', 'harga_diskon' => '']
        ]);
    @endphp

    <div class="border border-gray-200 rounded-lg overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-xs font-medium text-gray-500">
                    <th class="py-2.5 px-3">Warna *</th>
                    <th class="py-2.5 px-3">Ukuran *</th>
                    <th class="py-2.5 px-3">Kuota PO</th>
                    <th class="py-2.5 px-3">Harga Normal *</th>
                    <th class="py-2.5 px-3">Harga Diskon</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="variants-wrapper" class="divide-y divide-gray-200 text-sm">
                @foreach($variants as $i => $v)
                    <tr class="variant-row">
                        <td class="p-2">
                            <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $v['id'] ?? '' }}">
                            <input type="text" name="variants[{{ $i }}][warna]" value="{{ $v['warna'] ?? '' }}" placeholder="Sogan Klasik" required
                                   class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
                        </td>
                        <td class="p-2">
                            <input type="text" name="variants[{{ $i }}][ukuran]" value="{{ $v['ukuran'] ?? '' }}" placeholder="M" required
                                   class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
                        </td>
                        <td class="p-2">
                            <input type="number" min="1" name="variants[{{ $i }}][kuota_po]" value="{{ $v['kuota_po'] ?? '' }}" placeholder="Kosong = ∞"
                                   class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
                        </td>
                        <td class="p-2">
                            <input type="number" min="0" name="variants[{{ $i }}][harga_normal]" value="{{ $v['harga_normal'] ?? '' }}" placeholder="450000" required
                                   class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
                        </td>
                        <td class="p-2">
                            <input type="number" min="0" name="variants[{{ $i }}][harga_diskon]" value="{{ $v['harga_diskon'] ?? '' }}" placeholder="385000"
                                   class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
                        </td>
                        <td class="p-2 text-right">
                            <button type="button" class="remove-variant-btn text-xs text-red-600 hover:underline px-2 py-1">Hapus</button>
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

    addBtn.addEventListener('click', () => {
        const tr = document.createElement('tr');
        tr.className = 'variant-row';
        tr.innerHTML = `
            <td class="p-2">
                <input type="hidden" name="variants[${idx}][id]" value="">
                <input type="text" name="variants[${idx}][warna]" placeholder="Hitam Arang" required class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
            </td>
            <td class="p-2">
                <input type="text" name="variants[${idx}][ukuran]" placeholder="L" required class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
            </td>
            <td class="p-2">
                <input type="number" min="1" name="variants[${idx}][kuota_po]" placeholder="Kosong = ∞" class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
            </td>
            <td class="p-2">
                <input type="number" min="0" name="variants[${idx}][harga_normal]" placeholder="450000" required class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
            </td>
            <td class="p-2">
                <input type="number" min="0" name="variants[${idx}][harga_diskon]" placeholder="385000" class="w-full border border-gray-300 rounded px-2.5 py-1.5 text-sm">
            </td>
            <td class="p-2 text-right">
                <button type="button" class="remove-variant-btn text-xs text-red-600 hover:underline px-2 py-1">Hapus</button>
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