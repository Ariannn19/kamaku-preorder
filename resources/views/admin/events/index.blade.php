@extends('admin.layouts.app')

@section('title', 'Manajemen Event')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 font-sans text-tinta">
    {{-- Header Halaman --}}
    <div class="flex flex-col justify-between gap-4 border-b border-garis pb-5 sm:flex-row sm:items-center">
        <div>
            <h1 class="font-serif text-3xl font-semibold tracking-tight text-tinta">Manajemen Event Pre-Order</h1>
            <p class="mt-1.5 text-sm text-badan">Kelola jadwal pameran dan ketersediaan pengambilan di lokasi (OTS).</p>
        </div>
        <a href="{{ route('admin.events.create') }}"
            class="inline-flex min-h-11 items-center justify-center gap-2 bg-shibori px-4 text-sm font-semibold text-white transition-colors hover:bg-shibori-tua">
            <span aria-hidden="true">+</span>
            <span>Tambah Event</span>
        </a>
    </div>

    @if (session('success'))
    <div role="status" class="border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
    <div role="alert" class="border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    {{-- Kartu Daftar Event & Booth OTS --}}
    <div class="border border-garis bg-white">
        <div class="flex flex-col justify-between gap-3 border-b border-garis px-6 py-4 sm:flex-row sm:items-center">
            <h2 class="font-serif text-lg font-semibold text-tinta">Daftar Event &amp; Booth OTS</h2>

            <form method="GET" action="{{ route('admin.events.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="search-event" class="sr-only">Cari nama event atau lokasi booth</label>
                <input type="text"
                    id="search-event"
                    name="search"
                    value="{{ request('search', request('q')) }}"
                    placeholder="Nama event atau lokasi booth..."
                    class="min-h-11 w-64 border border-slate-500 bg-white px-3 text-sm text-tinta focus:border-shibori focus:outline-none focus:ring-2 focus:ring-shibori">
                <button type="submit"
                    class="inline-flex min-h-11 items-center border border-garis bg-white px-4 text-sm font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                    Cari
                </button>
                @if (request()->hasAny(['search', 'q']))
                <a href="{{ route('admin.events.index') }}"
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
                        <th scope="col" class="px-6 py-3.5">Banner</th>
                        <th scope="col" class="px-4 py-3.5">Nama Event</th>
                        <th scope="col" class="px-4 py-3.5">Periode (WIB)</th>
                        <th scope="col" class="px-4 py-3.5">Lokasi Booth OTS</th>
                        <th scope="col" class="px-4 py-3.5">Status</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis bg-white">
                    @forelse ($events as $event)
                    @php
                    $now = now();
                    $mulai = $event->tanggal_mulai ? \Carbon\Carbon::parse($event->tanggal_mulai) : null;
                    $akhir = $event->tanggal_berakhir ? \Carbon\Carbon::parse($event->tanggal_berakhir) : null;
                    @endphp
                    <tr class="transition-colors hover:bg-kanvas">
                        <td class="px-6 py-3.5">
                            @if ($event->banner_event)
                            <img src="{{ asset('storage/' . $event->banner_event) }}"
                                alt="{{ $event->nama_event }}"
                                class="h-12 w-24 border border-garis object-cover">
                            @else
                            <span class="inline-block border border-dashed border-garis bg-kanvas px-2.5 py-1 text-xs text-badan">
                                Tidak ada banner
                            </span>
                            @endif
                        </td>

                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-tinta">{{ $event->nama_event }}</div>
                            <div class="mt-0.5 text-xs tabular-nums text-badan">
                                {{ $event->products_count ?? $event->products->count() }} produk terhubung
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-tinta">
                            {{ $mulai?->format('d M Y H:i') }} s.d. {{ $akhir?->format('d M Y H:i') }}
                        </td>

                        <td class="px-4 py-3.5 text-sm text-badan">
                            {{ $event->lokasi_booth_ots }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-3.5">
                            @if (! $event->is_po_open)
                            <span class="inline-block border border-red-300 bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">
                                PO Ditutup
                            </span>
                            @elseif ($mulai && $akhir && $now->between($mulai, $akhir))
                            <span class="inline-block bg-shibori px-2.5 py-0.5 text-xs font-semibold text-white">
                                Aktif
                            </span>
                            @elseif ($mulai && $now->lt($mulai))
                            <span class="inline-block border border-shibori bg-shibori-muda px-2.5 py-0.5 text-xs font-semibold text-shibori">
                                Akan Datang
                            </span>
                            @else
                            <span class="inline-block border border-garis bg-kanvas px-2.5 py-0.5 text-xs font-medium text-badan">
                                Selesai
                            </span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-6 py-3.5 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.events.edit', $event) }}"
                                    class="inline-flex min-h-10 items-center border border-garis bg-white px-3.5 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                                    Edit
                                </a>

                                <form method="POST"
                                    action="{{ route('admin.events.destroy', $event) }}"
                                    class="inline"
                                    data-confirm="Arsipkan event {{ $event->nama_event }}?"
                                    onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex min-h-10 items-center border border-red-300 bg-white px-3.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-50">
                                        Arsipkan
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-badan">
                            Belum ada data event. Klik <strong>+ Tambah Event</strong> untuk membuat jadwal event baru.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($events, 'hasPages') && $events->hasPages())
        <div class="border-t border-garis px-6 py-4">
            {{ $events->links() }}
        </div>
        @endif
    </div>
</div>
@endsection