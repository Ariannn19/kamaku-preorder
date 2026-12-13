@props([
    'event' => null,
    'image' => null,
    'alt' => 'Foto brand KamaKu',
    'heading' => 'KamaKu',
    'description' => 'Produk KamaKu dijual lewat sistem pre-order. Tanggal buka dan tutup PO serta estimasi produksi tertera pada setiap produk.',
])

@php
    $path = $event ? $event->banner_event : $image;
    $src = $path
        ? (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://', '/']) ? $path : asset('storage/'.$path))
        : null;
    $judul = $event ? $event->nama_event : $heading;
    $isi = $event ? $event->deskripsi : $description;
    $teksAlt = $event ? 'Banner '.$event->nama_event : $alt;
    $lokasi = $event ? $event->lokasi_booth_ots : null;

    $mulai = $event && $event->tanggal_mulai
        ? \Illuminate\Support\Carbon::parse($event->tanggal_mulai)->locale('id')
        : null;
    $selesai = $event && $event->tanggal_berakhir
        ? \Illuminate\Support\Carbon::parse($event->tanggal_berakhir)->locale('id')
        : null;

    $tanggal = null;
    if ($mulai && $selesai && ! $mulai->isSameDay($selesai)) {
        $tanggal = $mulai->translatedFormat('j F Y').' sampai '.$selesai->translatedFormat('j F Y');
    } elseif ($mulai) {
        $tanggal = $mulai->translatedFormat('j F Y');
    }
@endphp

<section aria-labelledby="hero-title" class="border border-stone-200 bg-white">
    @if ($src)
        <img src="{{ $src }}"
             alt="{{ $teksAlt }}"
             width="1680"
             height="720"
             fetchpriority="high"
             decoding="async"
             class="h-72 w-full object-cover md:h-96">
    @else
        <div role="img" aria-label="Banner belum tersedia" class="flex h-72 w-full items-center justify-center bg-stone-100 text-sm text-stone-700 md:h-96">
            Banner belum tersedia
        </div>
    @endif

    <div class="border-t border-stone-200 p-6 md:grid md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] md:gap-10 md:p-8">
        <div>
            <h1 id="hero-title" class="font-serif text-3xl font-semibold leading-tight text-tinta md:text-4xl">{{ $judul }}</h1>
            <span aria-hidden="true" class="mt-4 block h-0.5 w-14 bg-sogan"></span>
        </div>

        <div class="mt-5 md:mt-0">
            @if ($tanggal || $lokasi)
                <dl class="mb-5 grid gap-4 sm:grid-cols-2">
                    @if ($tanggal)
                        <div>
                            <dt class="text-sm text-stone-600">Tanggal</dt>
                            <dd class="mt-0.5 text-base font-medium text-tinta">{{ $tanggal }}</dd>
                        </div>
                    @endif
                    @if ($lokasi)
                        <div>
                            <dt class="text-sm text-stone-600">Lokasi booth OTS</dt>
                            <dd class="mt-0.5 text-base font-medium text-tinta">{{ $lokasi }}</dd>
                        </div>
                    @endif
                </dl>
            @endif

            @if ($isi)
                <p class="max-w-prose text-base leading-relaxed text-stone-700">{{ $isi }}</p>
            @endif

            @if (! $slot->isEmpty())
                <div class="mt-6">{{ $slot }}</div>
            @endif
        </div>
    </div>
</section>
