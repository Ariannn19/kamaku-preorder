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

    $harga = $product->variants->pluck('harga_aktif')->filter(fn ($nilai) => $nilai !== null);
    $rupiah = fn ($nilai) => 'Rp '.number_format($nilai, 0, ',', '.');
    $teksHarga = null;
    if ($harga->isNotEmpty()) {
        $termurah = $harga->min();
        $termahal = $harga->max();
        $teksHarga = $termurah == $termahal ? $rupiah($termurah) : $rupiah($termurah).' - '.$rupiah($termahal);
    }

    $tanggal = fn ($nilai) => \Illuminate\Support\Carbon::parse($nilai)->locale('id')->translatedFormat('j F Y');
    $jadwal = null;
    if ($status === 'coming_soon' && $product->tanggal_buka_po) {
        $jadwal = 'PO buka '.$tanggal($product->tanggal_buka_po);
    } elseif ($status === 'open' && $product->tanggal_tutup_po) {
        $jadwal = 'PO tutup '.$tanggal($product->tanggal_tutup_po);
    } elseif ($status === 'closed' && $product->tanggal_tutup_po) {
        $jadwal = 'PO ditutup '.$tanggal($product->tanggal_tutup_po);
    }

    $nonaktif = in_array($status, ['closed', 'coming_soon'], true);
    $teksTombol = $status === 'coming_soon' ? 'PO Belum Dibuka' : 'PO Sudah Ditutup';

    $foto = $product->foto_produk;
    $src = $foto
        ? (\Illuminate\Support\Str::startsWith($foto, ['http://', 'https://', '/']) ? $foto : asset('storage/'.$foto))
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
        <p class="w-fit px-2 py-0.5 text-xs font-medium {{ $kelasBadge }}">{{ $label }}</p>
        <h3 class="font-serif text-lg font-semibold leading-snug text-tinta">{{ $product->nama_produk }}</h3>
        <p class="text-sm font-medium tabular-nums text-tinta">{{ $teksHarga ?? 'Harga belum tersedia' }}</p>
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
