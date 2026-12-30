@props(['product'])

@php
    $status = $product->po_status;

    $label = [
        'coming_soon' => 'PO Coming Soon',
        'open' => 'PO Open',
        'closed' => 'PO Closed',
    ][$status] ?? 'PO Closed';

    $kelasBadge = [
        'coming_soon' => 'border border-shibori bg-white text-shibori',
        'open' => 'border border-shibori bg-shibori text-white',
        'closed' => 'border border-garis bg-shibori-muda text-badan',
    ][$status] ?? 'border border-garis bg-shibori-muda text-badan';

    $detailMeta = $product->variants
        ->where('is_active', true)
        ->flatMap(fn ($variant) => $variant->details->where('is_active', true))
        ->map(function ($detail): array {
            $asli = (int) $detail->harga_asli;
            $promo = $detail->harga_promo !== null ? (int) $detail->harga_promo : null;
            $hasDiscount = $promo !== null && $promo < $asli;
            $aktif = $hasDiscount ? $promo : $asli;

            return [
                'asli' => $asli,
                'aktif' => $aktif,
                'has_discount' => $hasDiscount,
            ];
        })
        ->filter(fn (array $item): bool => $item['aktif'] > 0)
        ->values();

    $rupiah = fn (int $nilai): string => 'Rp ' . number_format($nilai, 0, ',', '.');
    $teksHarga = null;
    $hargaCoret = null;
    $hasAnyDiscount = $detailMeta->contains('has_discount', true);

    if ($detailMeta->isNotEmpty()) {
        $termurah = $detailMeta->min('aktif');
        $termahal = $detailMeta->max('aktif');
        $teksHarga = $termurah === $termahal
            ? $rupiah($termurah)
            : $rupiah($termurah) . ' - ' . $rupiah($termahal);

        if ($hasAnyDiscount) {
            $cheapestDiscounted = $detailMeta->where('has_discount', true)->sortBy('aktif')->first();
            $hargaCoret = $cheapestDiscounted ? $rupiah($cheapestDiscounted['asli']) : null;
            $hargaPromoAcuan = $cheapestDiscounted ? $rupiah($cheapestDiscounted['aktif']) : null;
        }
    }

    $tanggal = fn ($nilai) => \Illuminate\Support\Carbon::parse($nilai)->locale('id')->translatedFormat('j F Y');
    $jadwal = null;
    if ($status === 'coming_soon' && $product->tanggal_buka_po) {
        $jadwal = 'PO buka ' . $tanggal($product->tanggal_buka_po);
    } elseif ($status === 'open' && $product->tanggal_tutup_po) {
        $jadwal = 'PO tutup ' . $tanggal($product->tanggal_tutup_po);
    } elseif ($status === 'closed' && $product->tanggal_tutup_po) {
        $jadwal = 'PO ditutup ' . $tanggal($product->tanggal_tutup_po);
    }

    $nonaktif = in_array($status, ['closed', 'coming_soon'], true);
    $teksTombol = $status === 'coming_soon' ? 'PO Belum Dibuka' : 'PO Sudah Ditutup';

    $foto = $product->foto_produk;
    $src = $foto
        ? (\Illuminate\Support\Str::startsWith($foto, ['http://', 'https://', '/']) ? $foto : asset('storage/' . ltrim($foto, '/')))
        : null;
@endphp

<article class="flex h-full flex-col border border-garis bg-white">
    @if ($src)
        <img src="{{ $src }}"
             alt="{{ $product->nama_produk }}"
             width="600"
             height="800"
             loading="lazy"
             decoding="async"
             class="aspect-[3/4] w-full object-cover">
    @else
        <div role="img" aria-label="Foto produk belum tersedia" class="flex aspect-[3/4] w-full items-center justify-center bg-shibori-muda px-4 text-center text-sm text-badan">
            Foto produk belum tersedia
        </div>
    @endif

    <div class="flex flex-1 flex-col gap-2 p-3 sm:p-4">
        <div class="flex flex-wrap items-center gap-1.5">
            <p class="w-fit px-2 py-0.5 text-xs font-medium {{ $kelasBadge }}">{{ $label }}</p>
            @if ($product->event)
                <span class="max-w-full truncate border border-shibori bg-shibori-muda px-2 py-0.5 text-xs font-medium text-shibori">
                    {{ $product->event->nama_event }}
                </span>
            @else
                <span class="border border-garis bg-white px-2 py-0.5 text-xs text-badan">General</span>
            @endif
            @if ($hasAnyDiscount)
                <span class="border border-red-800 bg-red-50 px-2 py-0.5 text-xs font-medium text-red-950">Promo</span>
            @endif
        </div>

        <h3 class="font-serif text-lg font-semibold leading-snug text-tinta">{{ $product->nama_produk }}</h3>

        @if ($teksHarga)
            <div class="space-y-0.5">
                <p class="text-sm font-medium tabular-nums text-tinta">{{ $teksHarga }}</p>
                @if ($hargaCoret && $detailMeta->min('aktif') === $detailMeta->max('aktif'))
                    <p class="text-xs tabular-nums text-badan line-through">{{ $hargaCoret }}</p>
                @elseif ($hargaCoret && isset($hargaPromoAcuan))
                    <p class="text-xs tabular-nums text-badan">
                        <span class="line-through">{{ $hargaCoret }}</span>
                        <span class="font-medium text-red-950"> &rarr; {{ $hargaPromoAcuan }}</span>
                    </p>
                @endif
            </div>
        @else
            <p class="text-sm font-medium text-badan">Harga belum tersedia</p>
        @endif

        @if ($jadwal)
            <p class="text-sm text-badan">{{ $jadwal }}</p>
        @endif

        <div class="mt-auto pt-3">
            @if ($nonaktif)
                <button type="button" disabled class="flex min-h-11 w-full items-center justify-center border border-garis bg-shibori-muda px-4 text-sm font-medium text-badan">{{ $teksTombol }}</button>
            @else
                <a href="{{ route('products.show', $product) }}" class="flex min-h-11 w-full items-center justify-center bg-shibori px-4 text-center text-sm font-medium text-white underline-offset-4 hover:bg-shibori-tua hover:underline active:bg-tinta">Lihat Detail dan Pesan</a>
            @endif
        </div>
    </div>
</article>
